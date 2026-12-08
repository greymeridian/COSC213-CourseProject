<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/market_history.php';

/**
 * Converts the API Last-Modified header to a UTC database timestamp.
 */
function sourceTimestamp(array $headers): string
{
    $header = $headers['last-modified'] ?? '';

    if ($header === '') {
        throw new RuntimeException(
            'Missing source modification timestamp.'
        );
    }

    $timestamp = strtotime($header);

    if ($timestamp === false) {
        throw new RuntimeException(
            'Invalid source modification timestamp.'
        );
    }

    return gmdate('Y-m-d H:i:s', $timestamp);
}

/**
 * Resolves a ruleset and auction house to an internal market ID.
 */
function resolveMarket(
    mysqli $connection,
    int $rulesetId,
    int $auctionHouseId
): int {
    $stmt = $connection->prepare(
        'SELECT market_id
         FROM markets
         WHERE ruleset_id = ?
         AND auction_house_id = ?'
    );

    $stmt->bind_param('ii', $rulesetId, $auctionHouseId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row === null) {
        throw new RuntimeException('Unknown market.');
    }

    return (int) $row['market_id'];
}

/**
 * Finds an existing snapshot for the same source timestamp.
 */
function findSnapshot(
    mysqli $connection,
    int $marketId,
    string $listingType,
    string $sourceModifiedAt
): ?array {
    $stmt = $connection->prepare(
        'SELECT snapshot_id, inventory_hash
         FROM market_snapshots
         WHERE market_id = ?
         AND listing_type = ?
         AND source_modified_at = ?'
    );

    $stmt->bind_param(
        'iss',
        $marketId,
        $listingType,
        $sourceModifiedAt
    );

    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row;
}

/**
 * Retrieves the newest stored source timestamp for a market.
 */
function latestSourceTimestamp(
    mysqli $connection,
    int $marketId,
    string $listingType
): ?string {
    $stmt = $connection->prepare(
        'SELECT source_modified_at
         FROM market_snapshots
         WHERE market_id = ?
         AND listing_type = ?
         ORDER BY source_modified_at DESC
         LIMIT 1'
    );

    $stmt->bind_param('is', $marketId, $listingType);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row['source_modified_at'] ?? null;
}

/**
 * Persists one complete inventory snapshot atomically.
 *
 * Existing item metadata is preserved.
 * Duplicate source snapshots are not inserted.
 */
function persistMarket(
    mysqli $connection,
    int $marketId,
    string $listingType,
    string $sourceModifiedAt,
    array $result
): array {
    if (!in_array(
        $listingType,
        ['auction', 'commodity'],
        true
    )) {
        throw new InvalidArgumentException(
            'Invalid listing type.'
        );
    }

    $connection->begin_transaction();

    try {
        // Serialize persistence operations for this market.
        $lock = $connection->prepare(
            'SELECT market_id
             FROM markets
             WHERE market_id = ?
             FOR UPDATE'
        );

        $lock->bind_param('i', $marketId);
        $lock->execute();

        $market = $lock->get_result()->fetch_assoc();
        $lock->close();

        if ($market === null) {
            throw new RuntimeException('Unknown market.');
        }

        $latest = latestSourceTimestamp(
            $connection,
            $marketId,
            $listingType
        );

        if ($latest !== null && $sourceModifiedAt < $latest) {
            throw new RuntimeException(
                'Received an older market inventory.'
            );
        }

        $previousSnapshot = $latest === null
            ? null
            : findSnapshot(
                $connection,
                $marketId,
                $listingType,
                $latest
            );

        $previousSnapshotId = (int) (
            $previousSnapshot['snapshot_id'] ?? 0
        );

        $existing = findSnapshot(
            $connection,
            $marketId,
            $listingType,
            $sourceModifiedAt
        );

        if ($existing !== null) {
            if (
                $existing['inventory_hash']
                !== $result['inventory_hash']
            ) {
                throw new RuntimeException(
                    'Inventory changed without a new source timestamp.'
                );
            }

            $connection->commit();

            return [
                'status' => 'skipped',
                'snapshot_id' => (int) $existing['snapshot_id'],
                'statistics_inserted' => 0
            ];
        }

        $snapshot = $connection->prepare(
            'INSERT INTO market_snapshots (
                market_id,
                listing_type,
                source_modified_at,
                listing_count,
                unique_item_count,
                inventory_hash
             ) VALUES (?, ?, ?, ?, ?, ?)'
        );

        $snapshot->bind_param(
            'issiis',
            $marketId,
            $listingType,
            $sourceModifiedAt,
            $result['listing_count'],
            $result['unique_item_count'],
            $result['inventory_hash']
        );

        $snapshot->execute();

        $snapshotId = $connection->insert_id;

        $snapshot->close();

        $item = $connection->prepare(
            'INSERT INTO items (item_id)
             VALUES (?)
             ON DUPLICATE KEY UPDATE item_id = item_id'
        );

        $variant = $connection->prepare(
            'INSERT INTO item_variants (
                item_id,
                variant_hash,
                item_context,
                bonus_lists,
                modifiers
             ) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                variant_id = LAST_INSERT_ID(variant_id)'
        );

        $statistics = $connection->prepare(
            'INSERT INTO market_statistics (
                snapshot_id,
                variant_id,
                listing_count,
                total_quantity,
                priced_listing_count,
                priced_quantity,
                min_price,
                max_price,
                median_price,
                average_price
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $registeredItems = [];
        $inserted = 0;

        foreach ($result['statistics'] as $group) {
            $itemId = $group['item_id'];

            if (!isset($registeredItems[$itemId])) {
                $item->bind_param('i', $itemId);
                $item->execute();

                $registeredItems[$itemId] = true;
            }

            $variantHash = $group['variant_hash'];
            $context = $group['variant']['context'];

            $bonuses = json_encode(
                $group['variant']['bonus_lists'],
                JSON_THROW_ON_ERROR
            );

            $modifiers = json_encode(
                $group['variant']['modifiers'],
                JSON_THROW_ON_ERROR
            );

            $variant->bind_param(
                'isiss',
                $itemId,
                $variantHash,
                $context,
                $bonuses,
                $modifiers
            );

            $variant->execute();

            $variantId = $connection->insert_id;

            $statistics->bind_param(
                'iiiiiiiiii',
                $snapshotId,
                $variantId,
                $group['listing_count'],
                $group['total_quantity'],
                $group['priced_listing_count'],
                $group['priced_quantity'],
                $group['min_price'],
                $group['max_price'],
                $group['median_price'],
                $group['average_price']
            );

            $statistics->execute();

            $inserted++;
        }

        $item->close();
        $variant->close();
        $statistics->close();

        if ($inserted !== $result['variant_count']) {
            throw new RuntimeException(
                'Persisted variant count does not match aggregation.'
            );
        }

        recordMarketHistory(
            $connection,
            $snapshotId,
            $previousSnapshotId
        );

        // Historical observations are now stored independently.
        $delete = $connection->prepare(
            'DELETE FROM market_snapshots
             WHERE market_id = ?
               AND listing_type = ?
               AND snapshot_id <> ?'
        );

        $delete->bind_param(
            'isi',
            $marketId,
            $listingType,
            $snapshotId
        );

        $delete->execute();
        $delete->close();

        $connection->commit();

        return [
            'status' => 'inserted',
            'snapshot_id' => $snapshotId,
            'statistics_inserted' => $inserted
        ];
    } catch (Throwable $error) {
        $connection->rollback();

        throw $error;
    }
}
