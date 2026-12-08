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
$markets = getMarkets();

$marketIds = array_map(
    'intval',
    array_column($markets, 'market_id')
);

$preferredMarket = getPreferredMarket(currentUserId());

$marketId = filter_input(
    INPUT_GET,
    'market',
    FILTER_VALIDATE_INT
) ?: ($preferredMarket ?? 19);

if (!in_array($marketId, $marketIds, true)) {
    $marketId = $marketIds[0] ?? 0;
}

$listingType = $_GET['type'] ?? 'commodity';

if (!in_array($listingType, ['auction', 'commodity'], true)) {
    $listingType = 'commodity';
}

$search = is_string($_GET['search'] ?? null)
    ? trim(substr($_GET['search'], 0, 255))
    : '';

$classId = filter_input(
    INPUT_GET,
    'class',
    FILTER_VALIDATE_INT
);

$subclassId = filter_input(
    INPUT_GET,
    'subclass',
    FILTER_VALIDATE_INT
);

$quality = is_string($_GET['quality'] ?? null)
    ? $_GET['quality']
    : '';

$sortOptions = [
    'name' => 'COALESCE(i.name, CONCAT("Item #", i.item_id))',
    'quantity' => 'st.total_quantity',
    'listings' => 'st.listing_count',
    'minimum' => 'st.min_price',
    'maximum' => 'st.max_price',
    'median' => 'st.median_price',
    'average' => 'st.average_price'
];

$sortLabels = [
    'name' => 'Item name',
    'quantity' => 'Available quantity',
    'listings' => 'Listing count',
    'minimum' => 'Minimum price',
    'maximum' => 'Maximum price',
    'median' => 'Median price',
    'average' => 'Average price'
];

$sort = is_string($_GET['sort'] ?? null)
    ? $_GET['sort']
    : 'quantity';

if (!isset($sortOptions[$sort])) {
    $sort = 'quantity';
}

$direction = ($_GET['direction'] ?? '') === 'asc'
    ? 'ASC'
    : 'DESC';

$page = max(
    1,
    filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1
);

$pageSize = 50;

$classes = $connection->query(
    'SELECT class_id, name
     FROM item_classes
     ORDER BY name'
)->fetch_all(MYSQLI_ASSOC);

$subclasses = [];

if (is_int($classId)) {
    $stmt = $connection->prepare(
        'SELECT subclass_id, name
         FROM item_subclasses
         WHERE class_id = ?
         ORDER BY name'
    );

    $stmt->bind_param('i', $classId);
    $stmt->execute();

    $subclasses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    $validSubclasses = array_map(
        'intval',
        array_column($subclasses, 'subclass_id')
    );

    if (!in_array($subclassId, $validSubclasses, true)) {
        $subclassId = null;
    }
} else {
    $subclassId = null;
}

$qualities = $connection->query(
    'SELECT DISTINCT quality
     FROM items
     WHERE quality IS NOT NULL
     ORDER BY quality'
)->fetch_all(MYSQLI_ASSOC);

$snapshot = getLatestSnapshot($marketId, $listingType);

$rows = [];
$total = 0;
$totalPages = 1;

if ($snapshot !== null) {
    $from = '
        FROM market_statistics st
        JOIN item_variants v
            ON st.variant_id = v.variant_id
        JOIN items i
            ON v.item_id = i.item_id
        LEFT JOIN item_classes c
            ON i.class_id = c.class_id
        LEFT JOIN item_subclasses sc
            ON i.class_id = sc.class_id
           AND i.subclass_id = sc.subclass_id
    ';

    $where = ['st.snapshot_id = ?'];

    $params = [(int) $snapshot['snapshot_id']];
    $types = 'i';

    if ($search !== '') {
        if (ctype_digit($search)) {
            $where[] = 'i.item_id = ?';
            $params[] = $search;
        } else {
            $where[] = 'i.name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $types .= 's';
    }

    if (is_int($classId)) {
        $where[] = 'i.class_id = ?';
        $params[] = $classId;
        $types .= 'i';
    }

    if (is_int($subclassId)) {
        $where[] = 'i.subclass_id = ?';
        $params[] = $subclassId;
        $types .= 'i';
    }

    if ($quality !== '') {
        $where[] = 'i.quality = ?';
        $params[] = $quality;
        $types .= 's';
    }

    $whereSql = ' WHERE ' . implode(' AND ', $where);

    $stmt = $connection->prepare(
        'SELECT COUNT(*) AS total'
        . $from
        . $whereSql
    );

    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $total = (int) $stmt->get_result()->fetch_assoc()['total'];

    $stmt->close();

    $totalPages = max(1, (int) ceil($total / $pageSize));
    $page = min($page, $totalPages);

    $offset = ($page - 1) * $pageSize;

    $orderBy = $sortOptions[$sort];

    $sql = '
        SELECT i.item_id,
               i.name,
               i.quality,
               i.icon_url,
               i.item_level,
               c.name AS item_class,
               sc.name AS item_subclass,
               v.variant_id,
               v.item_context,
               v.bonus_lists,
               v.modifiers,
               st.listing_count,
               st.total_quantity,
               st.priced_listing_count,
               st.priced_quantity,
               st.min_price,
               st.max_price,
               st.median_price,
               st.average_price
        ' . $from . $whereSql . "
        ORDER BY ($orderBy IS NULL),
                 $orderBy $direction,
                 v.variant_id ASC
        LIMIT ? OFFSET ?
    ";

    $params[] = $pageSize;
    $params[] = $offset;
    $types .= 'ii';

    $stmt = $connection->prepare($sql);

    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();
}

$queryParams = [
    'market' => $marketId,
    'type' => $listingType,
    'search' => $search,
    'class' => $classId,
    'subclass' => $subclassId,
    'quality' => $quality,
    'sort' => $sort,
    'direction' => strtolower($direction)
];

$pageTitle = 'Market Browser';

$connection->commit();

require __DIR__ . '/includes/header.php';
?>

<form method="get" action="/market.php" class="panel">

    <div class="filter-grid">

        <div class="form-group">
            <label for="market">Market</label>

            <select id="market" name="market">
                <?php foreach ($markets as $market): ?>
                    <option
                        value="<?= escape($market['market_id']) ?>"
                        <?= (int) $market['market_id'] === $marketId
                            ? 'selected' : '' ?>>
                        <?= escape(
                            $market['ruleset']
                            . ' — '
                            . $market['auction_house']
                            . ' (#'
                            . $market['auction_house_id']
                            . ')'
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="type">Listing type</label>

            <select id="type" name="type">
                <option value="commodity"
                    <?= $listingType === 'commodity'
                        ? 'selected' : '' ?>>
                    Commodities
                </option>

                <option value="auction"
                    <?= $listingType === 'auction'
                        ? 'selected' : '' ?>>
                    Regular auctions
                </option>
            </select>
        </div>

        <div class="form-group">
            <label for="search">Item name or ID</label>

            <input type="search" id="search" name="search"
                   maxlength="255"
                   value="<?= escape($search) ?>">
        </div>

        <div class="form-group">
            <label for="class">Item class</label>

            <select id="class" name="class">
                <option value="">All classes</option>

                <?php foreach ($classes as $class): ?>
                    <option value="<?= escape($class['class_id']) ?>"
                        <?= (int) $class['class_id'] === $classId
                            ? 'selected' : '' ?>>
                        <?= escape($class['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="subclass">Item subclass</label>

            <select id="subclass" name="subclass">
                <option value="">All subclasses</option>

                <?php foreach ($subclasses as $subclass): ?>
                    <option
                        value="<?= escape($subclass['subclass_id']) ?>"
                        <?= (int) $subclass['subclass_id'] === $subclassId
                            ? 'selected' : '' ?>>
                        <?= escape($subclass['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="quality">Quality</label>

            <select id="quality" name="quality">
                <option value="">All qualities</option>

                <?php foreach ($qualities as $entry): ?>
                    <option value="<?= escape($entry['quality']) ?>"
                        <?= $entry['quality'] === $quality
                            ? 'selected' : '' ?>>
                        <?= escape(ucfirst(strtolower($entry['quality']))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="sort">Sort by</label>

            <select id="sort" name="sort">
                <?php foreach ($sortLabels as $key => $label): ?>
                    <option value="<?= escape($key) ?>"
                        <?= $key === $sort ? 'selected' : '' ?>>
                        <?= escape($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="direction">Sort direction</label>

            <select id="direction" name="direction">
                <option value="desc"
                    <?= $direction === 'DESC' ? 'selected' : '' ?>>
                    Descending
                </option>

                <option value="asc"
                    <?= $direction === 'ASC' ? 'selected' : '' ?>>
                    Ascending
                </option>
            </select>
        </div>

    </div>

    <button type="submit">Apply filters</button>

    <a href="/market.php">Reset filters</a>

</form>

<?php if ($snapshot === null): ?>

    <section class="panel">
        <h2>No market data available</h2>

        <p>This market has not yet been collected.</p>
    </section>

<?php else: ?>

    <section class="panel">
        <h2>Latest market snapshot</h2>

        <p>
            Source updated:
            <?= escape($snapshot['source_modified_at']) ?> UTC
        </p>

        <p>
            Listings: <?= number_format($snapshot['listing_count']) ?>
            |
            Unique items:
            <?= number_format($snapshot['unique_item_count']) ?>
            |
            Matching variants: <?= number_format($total) ?>
        </p>
    </section>

    <?php if ($rows === []): ?>

        <p>No items match the selected filters.</p>

    <?php else: ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Item</th>
                        <th scope="col">Variant</th>
                        <th scope="col">Listings</th>
                        <th scope="col">Quantity</th>
                        <th scope="col">Minimum</th>
                        <th scope="col">Maximum</th>
                        <th scope="col">Median</th>
                        <th scope="col">Average</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <?php if ($row['icon_url'] !== null): ?>
                                    <img
                                        src="<?= escape($row['icon_url']) ?>"
                                        alt=""
                                        class="item-icon"
                                        loading="lazy">
                                <?php endif; ?>

                                <strong>
                                    <a href="/history.php?<?= escape(http_build_query([
                                        'variant' => $row['variant_id'],
                                        'market' => $marketId,
                                        'type' => $listingType
                                    ])) ?>">
                                        <?= escape(itemName($row)) ?>
                                    </a>
                                </strong>

                                <div class="muted">
                                    #<?= escape($row['item_id']) ?>

                                    <?php if ($row['quality'] !== null): ?>
                                        |
                                        <?= escape($row['quality']) ?>
                                    <?php endif; ?>
                                </div>

                                <div class="muted">
                                    <?= escape($row['item_class']) ?>
                                    <?= escape($row['item_subclass']) ?>
                                </div>
                            </td>

                            <td class="variant-description">
                                #<?= escape($row['variant_id']) ?>

                                <div class="muted">
                                    <?= escape(variantDescription($row)) ?>
                                </div>
                            </td>

                            <td>
                                <?= number_format($row['listing_count']) ?>
                            </td>

                            <td>
                                <?= number_format($row['total_quantity']) ?>
                            </td>

                            <td class="money">
                                <?= escape(formatMoney($row['min_price'])) ?>
                            </td>

                            <td class="money">
                                <?= escape(formatMoney($row['max_price'])) ?>
                            </td>

                            <td class="money">
                                <?= escape(formatMoney($row['median_price'])) ?>
                            </td>

                            <td class="money">
                                <?= escape(formatMoney($row['average_price'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <nav class="pagination" aria-label="Market result pages">

            <?php if ($page > 1): ?>
                <a href="?<?= escape(http_build_query(
                    array_merge($queryParams, ['page' => 1])
                )) ?>">First</a>

                <a href="?<?= escape(http_build_query(
                    array_merge($queryParams, ['page' => $page - 1])
                )) ?>">Previous</a>
            <?php endif; ?>

            <span>
                Page <?= number_format($page) ?>
                of <?= number_format($totalPages) ?>
            </span>

            <?php if ($page < $totalPages): ?>
                <a href="?<?= escape(http_build_query(
                    array_merge($queryParams, ['page' => $page + 1])
                )) ?>">Next</a>

                <a href="?<?= escape(http_build_query(
                    array_merge($queryParams, ['page' => $totalPages])
                )) ?>">Last</a>
            <?php endif; ?>

        </nav>

        <p class="muted">
            Prices represent listed buyout or commodity unit prices,
            not completed sales. Bid-only auctions are included in
            supply counts but excluded from price calculations.
        </p>

    <?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
