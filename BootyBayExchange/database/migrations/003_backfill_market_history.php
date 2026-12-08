<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../../src/includes/db.php';
require_once __DIR__ . '/../../src/includes/market_history.php';

$connection = db();

try {
    $connection->begin_transaction();

    $existing = $connection->query(
        'SELECT COUNT(*) AS total FROM market_history'
    )->fetch_assoc();

    if ((int) $existing['total'] !== 0) {
        throw new RuntimeException(
            'Historical storage must be empty before backfill.'
        );
    }

    $snapshots = $connection->query(
        'SELECT snapshot_id, market_id, listing_type
         FROM market_snapshots
         ORDER BY market_id,
                  listing_type,
                  source_modified_at'
    );

    $latest = [];
    $processed = 0;
    $removed = 0;

    while ($snapshot = $snapshots->fetch_assoc()) {
        $marketId = (int) $snapshot['market_id'];
        $listingType = $snapshot['listing_type'];
        $snapshotId = (int) $snapshot['snapshot_id'];

        $key = $marketId . ':' . $listingType;
        $previousId = $latest[$key] ?? 0;

        recordMarketHistory(
            $connection,
            $snapshotId,
            $previousId
        );

        $latest[$key] = $snapshotId;
        $processed++;
    }

    $snapshots->free();

    $delete = $connection->prepare(
        'DELETE FROM market_snapshots
         WHERE snapshot_id = ?'
    );

    $retained = array_fill_keys(
        array_values($latest),
        true
    );

    $snapshots = $connection->query(
        'SELECT snapshot_id FROM market_snapshots'
    );

    while ($snapshot = $snapshots->fetch_assoc()) {
        $snapshotId = (int) $snapshot['snapshot_id'];

        if (isset($retained[$snapshotId]) === false) {
            $delete->bind_param('i', $snapshotId);
            $delete->execute();

            $removed += $delete->affected_rows;
        }
    }

    $snapshots->free();
    $delete->close();

    $history = $connection->query(
        'SELECT COUNT(*) AS total FROM market_history'
    )->fetch_assoc();

    $connection->commit();

    echo "Inventories processed: $processed\n";
    echo "Live inventories retained: "
        . count($latest) . PHP_EOL;
    echo "Superseded inventories removed: $removed\n";
    echo "Historical observations: "
        . $history['total'] . PHP_EOL;

} catch (Throwable $error) {
    $connection->rollback();

    fwrite(
        STDERR,
        'Backfill failed: '
        . $error->getMessage() . PHP_EOL
    );

    exit(1);
}
