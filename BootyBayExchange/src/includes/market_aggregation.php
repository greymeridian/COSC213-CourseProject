<?php

declare(strict_types=1);

require_once __DIR__ . '/auction_stream.php';

/**
 * Normalizes item attributes for consistent variant identification.
 */
function normalizeVariant(array $item): array
{
    $bonuses = $item['bonus_lists'] ?? [];
    sort($bonuses, SORT_NUMERIC);

    $modifiers = $item['modifiers'] ?? [];

    usort(
        $modifiers,
        static fn(array $a, array $b): int =>
            [$a['type'], $a['value']]
            <=>
            [$b['type'], $b['value']]
    );

    return [
        'context' => $item['context'] ?? null,
        'bonus_lists' => $bonuses,
        'modifiers' => $modifiers
    ];
}

/**
 * Returns the quantity-weighted median unit price.
 */
function weightedMedian(array $prices, int $quantity): ?int
{
    if ($quantity === 0) {
        return null;
    }

    ksort($prices, SORT_NUMERIC);

    $lower = intdiv($quantity + 1, 2);
    $upper = intdiv($quantity, 2) + 1;

    $position = 0;
    $lowerPrice = null;

    foreach ($prices as $price => $weight) {
        $position += $weight;

        if ($lowerPrice === null && $position >= $lower) {
            $lowerPrice = (int) $price;
        }

        if ($position >= $upper) {
            $difference = (int) $price - $lowerPrice;

            return $lowerPrice
                + intdiv($difference, 2)
                + ($difference % 2);
        }
    }

    throw new RuntimeException(
        'Unable to calculate weighted median.'
    );
}

/**
 * Aggregates one auction inventory by item variant.
 *
 * Bid-only listings contribute to supply but not asking prices.
 */
function aggregateMarket($stream, string $listingType): array
{
    if (!in_array($listingType, ['auction', 'commodity'], true)) {
        throw new InvalidArgumentException(
            'Invalid listing type.'
        );
    }

    $groups = [];
    $items = [];
    $listingCount = 0;
    $totalQuantity = 0;
    $hash = hash_init('sha256');

    foreach (streamAuctions($stream) as $auction) {
        $itemId = $auction['item']['id'] ?? null;
        $quantity = $auction['quantity'] ?? null;

        if (
            !is_int($itemId) || $itemId <= 0 ||
            !is_int($quantity) || $quantity <= 0
        ) {
            throw new RuntimeException(
                'Invalid auction item or quantity.'
            );
        }

        $variant = normalizeVariant($auction['item']);

        $variantHash = hash(
            'sha256',
            json_encode($variant, JSON_THROW_ON_ERROR)
        );

        $key = $itemId . ':' . $variantHash;

        if (!isset($groups[$key])) {
            $groups[$key] = [
                'item_id' => $itemId,
                'variant_hash' => $variantHash,
                'variant' => $variant,
                'listing_count' => 0,
                'total_quantity' => 0,
                'priced_listing_count' => 0,
                'priced_quantity' => 0,
                'price_total' => 0,
                'prices' => [],
                'min_price' => null,
                'max_price' => null
            ];
        }

        $group = &$groups[$key];

        $group['listing_count']++;
        $group['total_quantity'] += $quantity;

        $listingCount++;
        $totalQuantity += $quantity;
        $items[$itemId] = true;

        hash_update(
            $hash,
            json_encode($auction, JSON_THROW_ON_ERROR) . "\n"
        );

        if ($listingType === 'commodity') {
            $price = $auction['unit_price'] ?? null;
        } else {
            // Observed regular auctions contain single items.
            // Reject unexpected stack pricing until verified.
            if ($quantity !== 1) {
                throw new RuntimeException(
                    'Unexpected regular auction stack quantity.'
                );
            }

            $price = $auction['buyout'] ?? null;
        }

        if (is_int($price) && $price > 0) {
            $group['priced_listing_count']++;
            $group['priced_quantity'] += $quantity;
            $remaining = PHP_INT_MAX - $group['price_total'];

            if ($price > intdiv($remaining, $quantity)) {
                throw new OverflowException(
                    'Weighted price total exceeds integer capacity.'
                );
            }

            $group['price_total'] += $price * $quantity;

            $group['prices'][$price] =
                ($group['prices'][$price] ?? 0) + $quantity;

            $group['min_price'] =
                $group['min_price'] === null
                    ? $price
                    : min($group['min_price'], $price);

            $group['max_price'] =
                $group['max_price'] === null
                    ? $price
                    : max($group['max_price'], $price);
        }

        unset($group);
    }

    foreach ($groups as &$group) {
        $quantity = $group['priced_quantity'];

        $group['median_price'] = weightedMedian(
            $group['prices'],
            $quantity
        );

        $group['average_price'] = null;

        if ($quantity > 0) {
            $total = $group['price_total'];
            $average = intdiv($total, $quantity);
            $remainder = $total % $quantity;

            $threshold = intdiv($quantity, 2)
                + ($quantity % 2);

            $group['average_price'] = $average
                + ($remainder >= $threshold ? 1 : 0);
        }

        unset($group['prices'], $group['price_total']);
    }

    unset($group);

    return [
        'listing_count' => $listingCount,
        'total_quantity' => $totalQuantity,
        'unique_item_count' => count($items),
        'variant_count' => count($groups),
        'inventory_hash' => hash_final($hash),
        'statistics' => $groups
    ];
}
