<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../includes/blizzard.php';
require_once __DIR__ . '/../includes/market_aggregation.php';
require_once __DIR__ . '/../includes/market_persistence.php';

if (
    $argc !== 4 ||
    !ctype_digit($argv[1]) ||
    !ctype_digit($argv[2]) ||
    !in_array($argv[3], ['auction', 'commodity'], true)
) {
    fwrite(
        STDERR,
        "Usage: php collect_market.php "
        . "<ruleset_id> <auction_house_id> "
        . "<auction|commodity>\n"
    );

    exit(1);
}

$rulesetId = (int) $argv[1];
$auctionHouseId = (int) $argv[2];
$listingType = $argv[3];

$start = microtime(true);

try {
    $connection = db();

    $marketId = resolveMarket(
        $connection,
        $rulesetId,
        $auctionHouseId
    );

    $client = new BlizzardClient();

    $path = "/data/wow/ruleset/$rulesetId"
          . "/auctions/$auctionHouseId";

    if ($listingType === 'commodity') {
        $path .= '/commodities';
    }

    echo "Market ID: $marketId\n";
    echo "Endpoint: $path\n";

    $latest = latestSourceTimestamp(
        $connection,
        $marketId,
        $listingType
    );

    $ifModifiedSince = $latest === null
        ? null
        : gmdate(
            'D, d M Y H:i:s',
            strtotime($latest . ' UTC')
        ) . ' GMT';

    $response = $client->download(
        $path,
        'dynamic',
        $ifModifiedSince
    );

    try {
        if ($response['status'] === 304) {
            if ($latest === null) {
                throw new RuntimeException(
                    'Unexpected HTTP 304 without a stored snapshot.'
                );
            }

            echo "Source timestamp: $latest UTC\n";
            echo "Status: unchanged\n";
            echo "Statistics inserted: 0\n";

            printf(
                "Execution time: %.2f seconds\n",
                microtime(true) - $start
            );

            return;
        }

        if ($response['status'] !== 200) {
            throw new RuntimeException(
                'API returned HTTP ' . $response['status']
            );
        }

        $sourceModifiedAt = sourceTimestamp(
            $response['headers']
        );

        echo "Source timestamp: $sourceModifiedAt UTC\n";

        $result = aggregateMarket(
            $response['stream'],
            $listingType
        );
    } finally {
        fclose($response['stream']);
    }

    echo "Listings: " . $result['listing_count'] . PHP_EOL;
    echo "Items: " . $result['unique_item_count'] . PHP_EOL;
    echo "Variants: " . $result['variant_count'] . PHP_EOL;

    $saved = persistMarket(
        $connection,
        $marketId,
        $listingType,
        $sourceModifiedAt,
        $result
    );

    echo "Status: " . $saved['status'] . PHP_EOL;
    echo "Snapshot ID: " . $saved['snapshot_id'] . PHP_EOL;

    echo "Statistics inserted: "
        . $saved['statistics_inserted'] . PHP_EOL;

    printf(
        "Peak PHP memory: %.2f MiB\n",
        memory_get_peak_usage(true) / 1048576
    );

    printf(
        "Execution time: %.2f seconds\n",
        microtime(true) - $start
    );
} catch (Throwable $error) {
    fwrite(
        STDERR,
        'Collection failed: ' . $error->getMessage() . PHP_EOL
    );

    exit(1);
}
