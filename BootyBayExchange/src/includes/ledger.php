<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Returns the authenticated user's trades in chronological order.
 */
function getUserTrades(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT t.*,
                i.name,
                i.icon_url,
                r.name AS ruleset,
                a.name AS auction_house,
                a.auction_house_id
         FROM trades t
         JOIN items i ON t.item_id = i.item_id
         JOIN markets m ON t.market_id = m.market_id
         JOIN rulesets r ON m.ruleset_id = r.ruleset_id
         JOIN auction_houses a
             ON m.auction_house_id = a.auction_house_id
         WHERE t.user_id = ?
         ORDER BY t.traded_at, t.trade_id'
    );

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $trades = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $trades;
}

/**
 * Calculates trading performance using FIFO acquisition costs.
 *
 * Inventory is tracked independently for each item and market.
 * All monetary values are expressed in copper.
 */
function calculateLedger(array $trades): array
{
    $inventory = [];

    $summary = [
        'purchase_count' => 0,
        'sale_count' => 0,
        'purchase_cost' => 0,
        'sales_revenue' => 0,
        'total_fees' => 0,
        'realized_profit' => 0,
        'inventory_quantity' => 0,
        'inventory_cost' => 0,
        'matched_quantity' => 0,
        'unmatched_quantity' => 0,
        'unmatched_revenue' => 0,
        'transactions' => []
    ];

    foreach ($trades as $trade) {
        $key = $trade['item_id'] . ':' . $trade['market_id'];

        $quantity = (int) $trade['quantity'];
        $unitPrice = (int) $trade['unit_price'];
        $fees = (int) $trade['fees'];
        $gross = $quantity * $unitPrice;

        $summary['total_fees'] += $fees;

        $inventory[$key] ??= [];

        $result = [
            'gross' => $gross,
            'acquisition_cost' => null,
            'realized_profit' => null,
            'matched_quantity' => 0,
            'unmatched_quantity' => 0
        ];

        if ($trade['trade_type'] === 'purchase') {
            $cost = $gross + $fees;

            $summary['purchase_count']++;
            $summary['purchase_cost'] += $cost;

            $inventory[$key][] = [
                'quantity' => $quantity,
                'cost' => $cost
            ];

            $result['acquisition_cost'] = $cost;
        } else {
            $netRevenue = $gross - $fees;

            $summary['sale_count']++;
            $summary['sales_revenue'] += $netRevenue;

            $remaining = $quantity;
            $acquisitionCost = 0;

            while ($remaining > 0 && $inventory[$key] !== []) {
                $lot = &$inventory[$key][0];

                $matched = min($remaining, $lot['quantity']);

                $cost = $matched === $lot['quantity']
                    ? $lot['cost']
                    : (int) round(
                        $lot['cost'] * $matched / $lot['quantity']
                    );

                $acquisitionCost += $cost;

                $lot['quantity'] -= $matched;
                $lot['cost'] -= $cost;

                $remaining -= $matched;

                $empty = $lot['quantity'] === 0;

                unset($lot);

                if ($empty) {
                    array_shift($inventory[$key]);
                }
            }

            $matchedQuantity = $quantity - $remaining;

            $matchedRevenue = (int) round(
                $netRevenue * $matchedQuantity / $quantity
            );

            $summary['matched_quantity'] += $matchedQuantity;
            $summary['unmatched_quantity'] += $remaining;

            $summary['unmatched_revenue'] +=
                $netRevenue - $matchedRevenue;

            $result['matched_quantity'] = $matchedQuantity;
            $result['unmatched_quantity'] = $remaining;

            if ($matchedQuantity > 0) {
                $profit = $matchedRevenue - $acquisitionCost;

                $summary['realized_profit'] += $profit;

                $result['acquisition_cost'] = $acquisitionCost;
                $result['realized_profit'] = $profit;
            }
        }

        $summary['transactions'][$trade['trade_id']] = $result;
    }

    foreach ($inventory as $lots) {
        foreach ($lots as $lot) {
            $summary['inventory_quantity'] += $lot['quantity'];
            $summary['inventory_cost'] += $lot['cost'];
        }
    }

    return $summary;
}
