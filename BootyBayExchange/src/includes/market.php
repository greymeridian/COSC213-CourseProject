<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Returns all registered markets with their ruleset and auction house.
 */
function getMarkets(): array
{
    return db()->query(
        'SELECT m.market_id,
                m.ruleset_id,
                m.auction_house_id,
                r.name AS ruleset,
                a.name AS auction_house
         FROM markets m
         JOIN rulesets r
             ON m.ruleset_id = r.ruleset_id
         JOIN auction_houses a
             ON m.auction_house_id = a.auction_house_id
         ORDER BY r.name, a.name, a.auction_house_id'
    )->fetch_all(MYSQLI_ASSOC);
}

/**
 * Returns the user's preferred market, if configured.
 */
function getPreferredMarket(?int $userId): ?int
{
    if ($userId === null) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT market_id
         FROM user_preferences
         WHERE user_id = ?'
    );

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return isset($row['market_id'])
        ? (int) $row['market_id']
        : null;
}

/**
 * Returns the latest collected snapshot for a market and listing type.
 */
function getLatestSnapshot(
    int $marketId,
    string $listingType
): ?array {
    $stmt = db()->prepare(
        'SELECT snapshot_id,
                source_modified_at,
                collected_at,
                listing_count,
                unique_item_count
         FROM market_snapshots
         WHERE market_id = ?
           AND listing_type = ?
         ORDER BY source_modified_at DESC
         LIMIT 1'
    );

    $stmt->bind_param('is', $marketId, $listingType);
    $stmt->execute();

    $snapshot = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $snapshot;
}

/**
 * Returns a readable label for items without available metadata.
 */
function itemName(array $item): string
{
    return $item['name'] ?? ('Item #' . $item['item_id']);
}

/**
 * Describes the attributes distinguishing an item variant.
 */
function variantDescription(array $variant): string
{
    $parts = [];

    if ($variant['item_context'] !== null) {
        $parts[] = 'Context: ' . $variant['item_context'];
    }

    $bonuses = json_decode(
        $variant['bonus_lists'] ?? '[]',
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!empty($bonuses)) {
        $parts[] = 'Bonuses: ' . implode(', ', $bonuses);
    }

    $modifiers = json_decode(
        $variant['modifiers'] ?? '[]',
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    foreach ($modifiers as $modifier) {
        $parts[] = 'Modifier '
            . $modifier['type']
            . ': '
            . $modifier['value'];
    }

    return $parts === []
        ? 'Base item'
        : implode('; ', $parts);
}
