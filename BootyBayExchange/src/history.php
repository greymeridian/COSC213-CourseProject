<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/market.php';

$connection = db();

$connection->query(
    'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ'
);

$connection->begin_transaction(
    MYSQLI_TRANS_START_READ_ONLY
    | MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT
);

$variantId = filter_input(
    INPUT_GET,
    'variant',
    FILTER_VALIDATE_INT
);

$marketId = filter_input(
    INPUT_GET,
    'market',
    FILTER_VALIDATE_INT
);

$listingType = $_GET['type'] ?? 'commodity';

if (
    !$variantId ||
    $variantId < 1 ||
    !$marketId ||
    $marketId < 1 ||
    !in_array($listingType, ['auction', 'commodity'], true)
) {
    http_response_code(400);
    exit('Invalid market or item variant.');
}

$days = filter_input(
    INPUT_GET,
    'days',
    FILTER_VALIDATE_INT
) ?: 30;

if (!in_array($days, [1, 7, 14, 30], true)) {
    $days = 30;
}

$stmt = $connection->prepare(
    'SELECT i.item_id,
            i.name,
            i.icon_url,
            i.quality,
            i.description,
            i.item_level,
            i.required_level,
            v.variant_id,
            v.item_context,
            v.bonus_lists,
            v.modifiers
     FROM item_variants v
     JOIN items i
         ON v.item_id = i.item_id
     WHERE v.variant_id = ?'
);

$stmt->bind_param('i', $variantId);
$stmt->execute();

$item = $stmt->get_result()->fetch_assoc();

$stmt->close();

$stmt = $connection->prepare(
    'SELECT r.name AS ruleset,
            a.name AS auction_house,
            a.auction_house_id
     FROM markets m
     JOIN rulesets r
         ON m.ruleset_id = r.ruleset_id
     JOIN auction_houses a
         ON m.auction_house_id = a.auction_house_id
     WHERE m.market_id = ?'
);

$stmt->bind_param('i', $marketId);
$stmt->execute();

$market = $stmt->get_result()->fetch_assoc();

$stmt->close();

if ($item === null || $market === null) {
    http_response_code(404);
    exit('Item variant or market not found.');
}

$stmt = $connection->prepare(
    'SELECT source_modified_at,
            listing_count,
            total_quantity,
            priced_quantity,
            min_price,
            max_price,
            median_price,
            average_price
     FROM market_history
     WHERE variant_id = ?
       AND market_id = ?
       AND listing_type = ?
       AND source_modified_at >= COALESCE(
           (
               SELECT MAX(previous.source_modified_at)
               FROM market_history previous
               WHERE previous.variant_id = ?
                 AND previous.market_id = ?
                 AND previous.listing_type = ?
                 AND previous.source_modified_at <
                     UTC_TIMESTAMP() - INTERVAL ? DAY
           ),
           UTC_TIMESTAMP() - INTERVAL ? DAY
       )
     ORDER BY source_modified_at ASC'
);

$stmt->bind_param(
    'iisiisii',
    $variantId,
    $marketId,
    $listingType,
    $variantId,
    $marketId,
    $listingType,
    $days,
    $days
);

$stmt->execute();

$history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();

function percentageChange(
    int|float|string|null $previous,
    int|float|string|null $current
): ?float {
    if (
        $previous === null ||
        $current === null ||
        (float) $previous === 0.0
    ) {
        return null;
    }

    return (
        ((float) $current - (float) $previous)
        / (float) $previous
    ) * 100;
}

function formatPercentage(?float $change): string
{
    return $change === null
        ? 'N/A'
        : sprintf('%+.2f%%', $change);
}

$latest = $history === []
    ? null
    : $history[array_key_last($history)];

$previous = count($history) > 1
    ? $history[count($history) - 2]
    : null;

$first = $history[0] ?? null;

$latestChange = percentageChange(
    $previous['median_price'] ?? null,
    $latest['median_price'] ?? null
);

$periodChange = percentageChange(
    $first['median_price'] ?? null,
    $latest['median_price'] ?? null
);

$supplyChange = percentageChange(
    $first['total_quantity'] ?? null,
    $latest['total_quantity'] ?? null
);

if (count($history) < 2) {
    $periodChange = null;
    $supplyChange = null;
}

$fluctuations = [];

$fluctuationThreshold = 10.0;

for ($index = 1; $index < count($history); $index++) {
    $change = percentageChange(
        $history[$index - 1]['median_price'],
        $history[$index]['median_price']
    );

    if (
        $change !== null &&
        abs($change) >= $fluctuationThreshold
    ) {
        $fluctuations[] = [
            'timestamp' => $history[$index]['source_modified_at'],
            'previous' => $history[$index - 1]['median_price'],
            'current' => $history[$index]['median_price'],
            'change' => $change
        ];
    }
}

$chartData = [];

$chartHistory = $history;
$liveSnapshot = getLatestSnapshot($marketId, $listingType);

if ($chartHistory !== [] && $liveSnapshot !== null) {
    $last = $chartHistory[array_key_last($chartHistory)];

    if (
        $liveSnapshot['source_modified_at']
        > $last['source_modified_at']
    ) {
        // Extend the chart without creating a historical record.
        $last['source_modified_at'] =
            $liveSnapshot['source_modified_at'];

        $chartHistory[] = $last;
    }
}

foreach ($chartHistory as $entry) {
    $point = [
        'timestamp' => $entry['source_modified_at'],
        'quantity' => (int) $entry['total_quantity'],
        'listings' => (int) $entry['listing_count']
    ];

    foreach (['min', 'max', 'median', 'average'] as $metric) {
        $price = $entry[$metric . '_price'];

        $point[$metric] = $price === null
            ? null
            : (int) $price;
    }

    $chartData[] = $point;
}

$pageTitle = itemName($item) . ' — Market History';

$connection->commit();

require __DIR__ . '/includes/header.php';
?>

<section class="panel">

    <h2>
        <?php if ($item['icon_url'] !== null): ?>
            <img src="<?= escape($item['icon_url']) ?>"
                 class="item-icon" alt="">
        <?php endif; ?>

        <?= escape(itemName($item)) ?>
    </h2>

    <p>Item ID: <?= escape($item['item_id']) ?></p>

    <p>Variant ID: <?= escape($variantId) ?></p>

    <p><?= escape(variantDescription($item)) ?></p>

    <?php if ($item['quality'] !== null): ?>
        <p>Quality: <?= escape($item['quality']) ?></p>
    <?php endif; ?>

    <?php if ($item['item_level'] !== null): ?>
        <p>Item level: <?= escape($item['item_level']) ?></p>
    <?php endif; ?>

    <?php if ($item['description'] !== null): ?>
        <p><?= escape($item['description']) ?></p>
    <?php endif; ?>

    <p>
        Market:
        <?= escape($market['ruleset']) ?> —
        <?= escape($market['auction_house']) ?>
        (#<?= escape($market['auction_house_id']) ?>)
    </p>

    <p>Listing type: <?= escape($listingType) ?></p>

    <a href="/market.php?<?= escape(http_build_query([
        'market' => $marketId,
        'type' => $listingType,
        'search' => $item['item_id']
    ])) ?>">Return to market</a>

</section>

<form method="get" action="/history.php" class="panel">

    <input type="hidden" name="variant"
           value="<?= escape($variantId) ?>">

    <input type="hidden" name="market"
           value="<?= escape($marketId) ?>">

    <input type="hidden" name="type"
           value="<?= escape($listingType) ?>">

    <label for="days">History period</label>

    <select id="days" name="days">
        <?php foreach ([1, 7, 14, 30] as $period): ?>
            <option value="<?= $period ?>"
                <?= $days === $period ? 'selected' : '' ?>>
                <?= $period ?> day<?= $period === 1 ? '' : 's' ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Apply</button>

</form>

<?php if ($history === []): ?>

    <section class="panel">
        <h2>No historical data available</h2>

        <p>No snapshots exist for the selected period.</p>
    </section>

<?php else: ?>

    <section class="panel">
        <h2>Market summary</h2>

        <p>
            Latest snapshot:
            <?= escape($latest['source_modified_at']) ?> UTC
        </p>

        <div class="filter-grid">

            <div>
                <strong>Current median price</strong>
                <p><?= escape(formatMoney($latest['median_price'])) ?></p>
            </div>

            <div>
                <strong>Current average price</strong>
                <p><?= escape(formatMoney($latest['average_price'])) ?></p>
            </div>

            <div>
                <strong>Available quantity</strong>
                <p><?= number_format((int) $latest['total_quantity']) ?></p>
            </div>

            <div>
                <strong>Previous snapshot change</strong>
                <p><?= escape(formatPercentage($latestChange)) ?></p>
            </div>

            <div>
                <strong>Period median price change</strong>
                <p><?= escape(formatPercentage($periodChange)) ?></p>
            </div>

            <div>
                <strong>Period supply change</strong>
                <p><?= escape(formatPercentage($supplyChange)) ?></p>
            </div>

        </div>

        <p>Snapshots collected: <?= count($history) ?></p>

        <?php if (count($history) < 2): ?>
            <p class="muted">
                Additional snapshots are required to calculate trends.
            </p>
        <?php endif; ?>

    </section>

    <section class="panel">
        <h2>Historical prices</h2>

        <label for="price-metric">Price statistic</label>

        <select id="price-metric">
            <option value="median">Median</option>
            <option value="average">Average</option>
            <option value="min">Minimum</option>
            <option value="max">Maximum</option>
        </select>

        <div class="history-chart">
            <canvas id="price-chart"
                    aria-label="Historical item prices"
                    role="img"></canvas>
        </div>

        <p id="price-chart-detail" class="muted"
           aria-live="polite">
            Select a data point to inspect its value.
        </p>
    </section>

    <section class="panel">
        <h2>Market supply</h2>

        <label for="supply-metric">Supply statistic</label>

        <select id="supply-metric">
            <option value="quantity">Available quantity</option>
            <option value="listings">Listing count</option>
        </select>

        <div class="history-chart">
            <canvas id="supply-chart"
                    aria-label="Historical market supply"
                    role="img"></canvas>
        </div>

        <p id="supply-chart-detail" class="muted"
           aria-live="polite">
            Select a data point to inspect its value.
        </p>
    </section>

    <section class="panel">
        <h2>Significant price fluctuations</h2>

        <p>
            Median price changes of at least
            <?= escape($fluctuationThreshold) ?>%
            between consecutive snapshots.
        </p>

        <?php if ($fluctuations === []): ?>

            <p>No significant fluctuations detected in this period.</p>

        <?php else: ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Timestamp (UTC)</th>
                            <th scope="col">Previous median</th>
                            <th scope="col">Current median</th>
                            <th scope="col">Change</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach (array_reverse($fluctuations) as $entry): ?>
                            <tr>
                                <td><?= escape($entry['timestamp']) ?></td>
                                <td><?= escape(formatMoney($entry['previous'])) ?></td>
                                <td><?= escape(formatMoney($entry['current'])) ?></td>
                                <td><?= escape(formatPercentage($entry['change'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>

    <section class="panel">
        <h2>Historical market statistics</h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Timestamp (UTC)</th>
                        <th scope="col">Listings</th>
                        <th scope="col">Quantity</th>
                        <th scope="col">Minimum</th>
                        <th scope="col">Maximum</th>
                        <th scope="col">Median</th>
                        <th scope="col">Average</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach (array_reverse($history) as $entry): ?>
                        <tr>
                            <td><?= escape($entry['source_modified_at']) ?></td>
                            <td><?= number_format((int) $entry['listing_count']) ?></td>
                            <td><?= number_format((int) $entry['total_quantity']) ?></td>
                            <td class="money"><?= escape(formatMoney($entry['min_price'])) ?></td>
                            <td class="money"><?= escape(formatMoney($entry['max_price'])) ?></td>
                            <td class="money"><?= escape(formatMoney($entry['median_price'])) ?></td>
                            <td class="money"><?= escape(formatMoney($entry['average_price'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </section>

    <script type="application/json" id="history-data">
        <?= json_encode(
            $chartData,
            JSON_HEX_TAG |
            JSON_HEX_AMP |
            JSON_HEX_APOS |
            JSON_HEX_QUOT |
            JSON_THROW_ON_ERROR
        ) ?>
    </script>

    <script src="/assets/history.js" defer></script>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
