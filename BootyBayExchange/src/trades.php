<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/market.php';
require_once __DIR__ . '/includes/ledger.php';

$accountId = requireLogin();

$trades = getUserTrades($accountId);
$summary = calculateLedger($trades);

$markets = getMarkets();

$search = is_string($_GET['search'] ?? null)
    ? trim(substr($_GET['search'], 0, 255))
    : '';

$marketFilter = filter_input(
    INPUT_GET,
    'market',
    FILTER_VALIDATE_INT
) ?: 0;

$typeFilter = $_GET['type'] ?? '';

if (!in_array($typeFilter, ['', 'purchase', 'sale'], true)) {
    $typeFilter = '';
}

$direction = ($_GET['direction'] ?? '') === 'asc'
    ? 'asc'
    : 'desc';

$filtered = array_filter(
    $trades,
    static function (array $trade) use (
        $search,
        $marketFilter,
        $typeFilter
    ): bool {
        if (
            $marketFilter !== 0 &&
            (int) $trade['market_id'] !== $marketFilter
        ) {
            return false;
        }

        if (
            $typeFilter !== '' &&
            $trade['trade_type'] !== $typeFilter
        ) {
            return false;
        }

        if ($search !== '') {
            if (ctype_digit($search)) {
                return (string) $trade['item_id'] === $search;
            }

            return stripos(itemName($trade), $search) !== false;
        }

        return true;
    }
);

if ($direction === 'desc') {
    $filtered = array_reverse($filtered);
}

$pageTitle = 'Trading Ledger';

require __DIR__ . '/includes/header.php';
?>

<p><a href="/trade.php">Record new transaction</a></p>

<section class="panel">

    <h2>Trading performance</h2>

    <p class="muted">
        Account-wide performance, calculated using FIFO acquisition
        costs independently for each item and market.
    </p>

    <div class="filter-grid">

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
            <strong>Total fees</strong>
            <p><?= escape(formatMoney($summary['total_fees'])) ?></p>
        </div>

        <div>
            <strong>Realized profit/loss</strong>

            <p class="<?= $summary['realized_profit'] < 0
                ? 'error' : 'success' ?>">

                <?= escape(formatMoney($summary['realized_profit'])) ?>

            </p>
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

        <div>
            <strong>Unmatched net revenue</strong>
            <p><?= escape(formatMoney($summary['unmatched_revenue'])) ?></p>
        </div>

    </div>

    <?php if ($summary['unmatched_quantity'] > 0): ?>

        <p class="muted">
            Sales without recorded acquisition costs are excluded
            from realized profit calculations.
        </p>

    <?php endif; ?>

</section>

<form method="get" action="/trades.php" class="panel">

    <h2>Filter transactions</h2>

    <div class="filter-grid">

        <div class="form-group">

            <label for="search">Item name or ID</label>

            <input type="search" id="search" name="search"
                   value="<?= escape($search) ?>">

        </div>

        <div class="form-group">

            <label for="market">Market</label>

            <select id="market" name="market">

                <option value="0">All markets</option>

                <?php foreach ($markets as $market): ?>

                    <option value="<?= escape($market['market_id']) ?>"
                        <?= (int) $market['market_id'] === $marketFilter
                            ? 'selected' : '' ?>>

                        <?= escape(
                            $market['ruleset'] . ' — '
                            . $market['auction_house']
                            . ' (#' . $market['auction_house_id'] . ')'
                        ) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="form-group">

            <label for="type">Transaction type</label>

            <select id="type" name="type">

                <option value="">All transactions</option>

                <option value="purchase"
                    <?= $typeFilter === 'purchase'
                        ? 'selected' : '' ?>>Purchases</option>

                <option value="sale"
                    <?= $typeFilter === 'sale'
                        ? 'selected' : '' ?>>Sales</option>

            </select>

        </div>

        <div class="form-group">

            <label for="direction">Date order</label>

            <select id="direction" name="direction">

                <option value="desc"
                    <?= $direction === 'desc'
                        ? 'selected' : '' ?>>Newest first</option>

                <option value="asc"
                    <?= $direction === 'asc'
                        ? 'selected' : '' ?>>Oldest first</option>

            </select>

        </div>

    </div>

    <button type="submit">Apply filters</button>

    <a href="/trades.php">Reset</a>

</form>

<section class="panel">

    <h2>Transaction history</h2>

    <p><?= number_format(count($filtered)) ?> matching transactions.</p>

    <?php if ($filtered === []): ?>

        <p>No matching transactions found.</p>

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
                        <th scope="col">Unit price</th>
                        <th scope="col">Gross value</th>
                        <th scope="col">Fees</th>
                        <th scope="col">Acquisition cost</th>
                        <th scope="col">Realized P/L</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($filtered as $trade): ?>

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
                                <?= escape(formatMoney($trade['unit_price'])) ?>
                            </td>

                            <td class="money">
                                <?= escape(formatMoney($result['gross'])) ?>
                            </td>

                            <td class="money">
                                <?= escape(formatMoney($trade['fees'])) ?>
                            </td>

                            <td class="money">
                                <?= escape(formatMoney(
                                    $result['acquisition_cost']
                                )) ?>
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
                                ) ?>">Edit / screenshots</a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
