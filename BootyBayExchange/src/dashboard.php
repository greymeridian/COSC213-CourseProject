<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/market.php';
require_once __DIR__ . '/includes/ledger.php';

$accountId = requireLogin();

$trades = getUserTrades($accountId);
$summary = calculateLedger($trades);

$recentTrades = array_slice(array_reverse($trades), 0, 5);

$preferredMarketId = getPreferredMarket($accountId);
$preferredMarket = null;

foreach (getMarkets() as $market) {
    if ((int) $market['market_id'] === $preferredMarketId) {
        $preferredMarket = $market;

        break;
    }
}

$stmt = db()->prepare(
    'SELECT w.watchlist_id,
            w.name,
            COUNT(wi.watchlist_item_id) AS item_count
     FROM watchlists w
     LEFT JOIN watchlist_items wi
         ON w.watchlist_id = wi.watchlist_id
     WHERE w.user_id = ?
     GROUP BY w.watchlist_id, w.name
     ORDER BY w.name'
);

$stmt->bind_param('i', $accountId);
$stmt->execute();

$watchlists = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();

$trackedItems = 0;

foreach ($watchlists as $watchlist) {
    $trackedItems += (int) $watchlist['item_count'];
}

$pageTitle = 'Dashboard';

require __DIR__ . '/includes/header.php';
?>

<section class="panel">

    <h2>Welcome, <?= escape($_SESSION['username']) ?></h2>

    <p>Manage your market research and trading activity.</p>

    <?php if ($preferredMarket !== null): ?>

        <p>
            <strong>Preferred market:</strong>

            <?= escape(
                $preferredMarket['ruleset'] . ' — '
                . $preferredMarket['auction_house']
                . ' (#' . $preferredMarket['auction_house_id'] . ')'
            ) ?>
        </p>

    <?php else: ?>

        <p>No preferred market configured.</p>

    <?php endif; ?>

    <p>
        <a href="/market.php">Browse market</a> |
        <a href="/preferences.php">Market preferences</a>
    </p>

</section>

<section class="panel">

    <h2>Trading performance</h2>

    <div class="filter-grid">

        <div>
            <strong>Transactions</strong>
            <p><?= number_format(count($trades)) ?></p>
        </div>

        <div>
            <strong>Purchase transactions</strong>
            <p><?= number_format($summary['purchase_count']) ?></p>
        </div>

        <div>
            <strong>Sale transactions</strong>
            <p><?= number_format($summary['sale_count']) ?></p>
        </div>

        <div>
            <strong>Total acquisition costs</strong>
            <p><?= escape(formatMoney($summary['purchase_cost'])) ?></p>
        </div>

        <div>
            <strong>Net sales revenue</strong>
            <p><?= escape(formatMoney($summary['sales_revenue'])) ?></p>
        </div>

        <div>
            <strong>Realized profit/loss</strong>

            <p class="<?= $summary['realized_profit'] < 0
                ? 'error' : 'success' ?>">

                <?= escape(formatMoney($summary['realized_profit'])) ?>

            </p>
        </div>

        <div>
            <strong>Total fees</strong>
            <p><?= escape(formatMoney($summary['total_fees'])) ?></p>
        </div>

        <div>
            <strong>Remaining inventory</strong>
            <p><?= number_format($summary['inventory_quantity']) ?></p>
        </div>

        <div>
            <strong>Remaining inventory cost</strong>
            <p><?= escape(formatMoney($summary['inventory_cost'])) ?></p>
        </div>

        <div>
            <strong>Unmatched sales quantity</strong>
            <p><?= number_format($summary['unmatched_quantity']) ?></p>
        </div>

    </div>

    <?php if ($summary['unmatched_quantity'] > 0): ?>

        <p class="muted">
            Sales without recorded acquisition costs are excluded
            from realized profit calculations.
        </p>

    <?php endif; ?>

    <p>
        <a href="/trades.php">View trading ledger</a> |
        <a href="/trade.php">Record transaction</a>
    </p>

</section>

<section class="panel">

    <h2>Watchlists</h2>

    <div class="filter-grid">

        <div>
            <strong>Watchlists</strong>
            <p><?= number_format(count($watchlists)) ?></p>
        </div>

        <div>
            <strong>Tracked item entries</strong>
            <p><?= number_format($trackedItems) ?></p>
        </div>

    </div>

    <?php if ($watchlists === []): ?>

        <p>No watchlists created.</p>

    <?php else: ?>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th scope="col">Watchlist</th>
                        <th scope="col">Tracked items</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($watchlists as $watchlist): ?>

                        <tr>
                            <td><?= escape($watchlist['name']) ?></td>

                            <td><?= number_format(
                                (int) $watchlist['item_count']
                            ) ?></td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

    <p><a href="/watchlists.php">Manage watchlists</a></p>

</section>

<section class="panel">

    <h2>Recent transactions</h2>

    <?php if ($recentTrades === []): ?>

        <p>No transactions recorded.</p>

    <?php else: ?>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th scope="col">Date (UTC)</th>
                        <th scope="col">Item</th>
                        <th scope="col">Market</th>
                        <th scope="col">Type</th>
                        <th scope="col">Quantity</th>
                        <th scope="col">Gross value</th>
                        <th scope="col">Realized P/L</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($recentTrades as $trade): ?>

                        <?php
                        $result = $summary['transactions'][$trade['trade_id']];
                        ?>

                        <tr>

                            <td><?= escape($trade['traded_at']) ?></td>

                            <td>

                                <?php if ($trade['icon_url'] !== null): ?>

                                    <img src="<?= escape($trade['icon_url']) ?>"
                                         class="item-icon" alt="">

                                <?php endif; ?>

                                <?= escape(itemName($trade)) ?>

                            </td>

                            <td>

                                <?= escape(
                                    $trade['ruleset'] . ' — '
                                    . $trade['auction_house']
                                    . ' (#' . $trade['auction_house_id'] . ')'
                                ) ?>

                            </td>

                            <td><?= escape(ucfirst($trade['trade_type'])) ?></td>

                            <td><?= number_format((int) $trade['quantity']) ?></td>

                            <td class="money">

                                <?= escape(formatMoney($result['gross'])) ?>

                            </td>

                            <td class="money">

                                <?= escape(formatMoney(
                                    $result['realized_profit']
                                )) ?>

                                <?php if ($result['unmatched_quantity'] > 0): ?>

                                    <div class="muted">
                                        <?= number_format(
                                            $result['unmatched_quantity']
                                        ) ?> unmatched
                                    </div>

                                <?php endif; ?>

                            </td>

                            <td>

                                <a href="/trade.php?id=<?= escape(
                                    $trade['trade_id']
                                ) ?>">View / edit</a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

    <p><a href="/trades.php">View all transactions</a></p>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
