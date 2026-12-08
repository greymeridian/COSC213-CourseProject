<?php

declare(strict_types=1);

/**
 * Records changed prices and supply between consecutive inventories.
 *
 * Must execute inside the market persistence transaction.
 */
function recordMarketHistory(
    mysqli $connection,
    int $snapshotId,
    int $previousSnapshotId
): void {
    $changed = $connection->prepare(
        'INSERT INTO market_history (
            market_id,
            variant_id,
            listing_type,
            source_modified_at,
            listing_count,
            total_quantity,
            priced_quantity,
            min_price,
            max_price,
            median_price,
            average_price
         )
         SELECT s.market_id,
                current.variant_id,
                s.listing_type,
                s.source_modified_at,
                current.listing_count,
                current.total_quantity,
                current.priced_quantity,
                current.min_price,
                current.max_price,
                current.median_price,
                current.average_price
         FROM market_statistics current
         JOIN market_snapshots s
             ON current.snapshot_id = s.snapshot_id
         LEFT JOIN market_statistics previous
             ON previous.variant_id = current.variant_id
            AND previous.snapshot_id = ?
         WHERE current.snapshot_id = ?
           AND (
               previous.variant_id IS NULL
               OR NOT (
                   current.listing_count
                       <=> previous.listing_count
                   AND current.total_quantity
                       <=> previous.total_quantity
                   AND current.priced_quantity
                       <=> previous.priced_quantity
                   AND current.min_price
                       <=> previous.min_price
                   AND current.max_price
                       <=> previous.max_price
                   AND current.median_price
                       <=> previous.median_price
                   AND current.average_price
                       <=> previous.average_price
               )
           )'
    );

    $changed->bind_param(
        'ii',
        $previousSnapshotId,
        $snapshotId
    );

    $changed->execute();
    $changed->close();

    // Record variants that are no longer available.
    $removed = $connection->prepare(
        'INSERT INTO market_history (
            market_id,
            variant_id,
            listing_type,
            source_modified_at,
            listing_count,
            total_quantity,
            priced_quantity,
            min_price,
            max_price,
            median_price,
            average_price
         )
         SELECT s.market_id,
                previous.variant_id,
                s.listing_type,
                s.source_modified_at,
                0, 0, 0,
                NULL, NULL, NULL, NULL
         FROM market_statistics previous
         JOIN market_snapshots s
             ON s.snapshot_id = ?
         LEFT JOIN market_statistics current
             ON current.variant_id = previous.variant_id
            AND current.snapshot_id = s.snapshot_id
         WHERE previous.snapshot_id = ?
           AND current.variant_id IS NULL'
    );

    $removed->bind_param(
        'ii',
        $snapshotId,
        $previousSnapshotId
    );

    $removed->execute();
    $removed->close();
}
