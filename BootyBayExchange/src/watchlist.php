<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/market.php';

$accountId = requireLogin();
$connection = db();

$watchlistId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$watchlistId || $watchlistId < 1) {
    http_response_code(400);
    exit('Invalid watchlist.');
}

$stmt = $connection->prepare(
    'SELECT watchlist_id, name
     FROM watchlists
     WHERE watchlist_id = ?
       AND user_id = ?'
);

$stmt->bind_param('ii', $watchlistId, $accountId);
$stmt->execute();

$watchlist = $stmt->get_result()->fetch_assoc();

$stmt->close();

if ($watchlist === null) {
    http_response_code(404);
    exit('Watchlist not found.');
}

$returnUrl = '/watchlist.php?id=' . $watchlistId;

$markets = getMarkets();

$marketIds = array_map(
    'intval',
    array_column($markets, 'market_id')
);

$preferredMarket = getPreferredMarket($accountId) ?? 19;

/**
 * Converts an optional decimal gold amount to integer copper.
 */
function parseTarget(mixed $value): ?int
{
    if ($value === '') {
        return null;
    }

    if (
        !is_string($value) ||
        !preg_match('/^\d{1,10}(?:\.\d{1,4})?$/D', $value)
    ) {
        throw new InvalidArgumentException(
            'Enter a valid non-negative gold amount.'
        );
    }

    $parts = explode('.', $value, 2);

    $gold = (int) $parts[0];

    $fraction = (int) str_pad(
        $parts[1] ?? '',
        4,
        '0'
    );

    if ($gold > 1000000000) {
        throw new InvalidArgumentException(
            'Price target exceeds the supported limit.'
        );
    }

    return toCopper(
        $gold,
        intdiv($fraction, 100),
        $fraction % 100
    );
}

/**
 * Converts stored copper into an editable gold amount.
 */
function targetInput(int|string|null $value): string
{
    if ($value === null) {
        return '';
    }

    $copper = (int) $value;

    return intdiv($copper, 10000)
        . '.'
        . str_pad(
            (string) ($copper % 10000),
            4,
            '0',
            STR_PAD_LEFT
        );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $action = $_POST['action'] ?? '';

    $entryId = filter_input(
        INPUT_POST,
        'entry_id',
        FILTER_VALIDATE_INT
    );

    if (in_array($action, ['update', 'delete'], true)) {
        if (!$entryId || $entryId < 1) {
            http_response_code(400);
            exit('Invalid watchlist item.');
        }

        $stmt = $connection->prepare(
            'SELECT wi.watchlist_item_id
             FROM watchlist_items wi
             JOIN watchlists w
                 ON wi.watchlist_id = w.watchlist_id
             WHERE wi.watchlist_item_id = ?
               AND wi.watchlist_id = ?
               AND w.user_id = ?'
        );

        $stmt->bind_param(
            'iii',
            $entryId,
            $watchlistId,
            $accountId
        );

        $stmt->execute();

        $owned = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        if ($owned === null) {
            http_response_code(404);
            exit('Watchlist item not found.');
        }
    }

    try {
        if (in_array($action, ['add', 'update'], true)) {
            $buyTarget = parseTarget(
                $_POST['buy_target'] ?? ''
            );

            $sellTarget = parseTarget(
                $_POST['sell_target'] ?? ''
            );

            $notes = is_string($_POST['notes'] ?? null)
                ? trim($_POST['notes'])
                : '';

            if (strlen($notes) > 500) {
                throw new InvalidArgumentException(
                    'Notes must not exceed 500 bytes.'
                );
            }
        }

        switch ($action) {
            case 'add':
                $itemId = filter_input(
                    INPUT_POST,
                    'item_id',
                    FILTER_VALIDATE_INT
                );

                $marketId = filter_input(
                    INPUT_POST,
                    'market',
                    FILTER_VALIDATE_INT
                );

                if (
                    !$itemId ||
                    $itemId < 1 ||
                    !in_array($marketId, $marketIds, true)
                ) {
                    throw new InvalidArgumentException(
                        'Invalid item or market.'
                    );
                }

                $stmt = $connection->prepare(
                    'INSERT INTO watchlist_items (
                        watchlist_id,
                        item_id,
                        market_id,
                        buy_target,
                        sell_target,
                        notes
                     )
                     SELECT w.watchlist_id, i.item_id,
                            ?, ?, ?, ?
                     FROM watchlists w
                     CROSS JOIN items i
                     WHERE w.watchlist_id = ?
                       AND w.user_id = ?
                       AND i.item_id = ?'
                );

                $stmt->bind_param(
                    'iiisiii',
                    $marketId,
                    $buyTarget,
                    $sellTarget,
                    $notes,
                    $watchlistId,
                    $accountId,
                    $itemId
                );

                $stmt->execute();

                $inserted = $stmt->affected_rows;

                $stmt->close();

                if ($inserted !== 1) {
                    throw new InvalidArgumentException(
                        'Item or watchlist not found.'
                    );
                }

                setFlash('Item added to watchlist.');

                break;

            case 'update':
                $stmt = $connection->prepare(
                    'UPDATE watchlist_items wi
                     JOIN watchlists w
                         ON wi.watchlist_id = w.watchlist_id
                     SET wi.buy_target = ?,
                         wi.sell_target = ?,
                         wi.notes = ?
                     WHERE wi.watchlist_item_id = ?
                       AND wi.watchlist_id = ?
                       AND w.user_id = ?'
                );

                $stmt->bind_param(
                    'iisiii',
                    $buyTarget,
                    $sellTarget,
                    $notes,
                    $entryId,
                    $watchlistId,
                    $accountId
                );

                $stmt->execute();
                $stmt->close();

                setFlash('Watchlist item updated.');

                break;

            case 'delete':
                $stmt = $connection->prepare(
                    'DELETE wi
                     FROM watchlist_items wi
                     JOIN watchlists w
                         ON wi.watchlist_id = w.watchlist_id
                     WHERE wi.watchlist_item_id = ?
                       AND wi.watchlist_id = ?
                       AND w.user_id = ?'
                );

                $stmt->bind_param(
                    'iii',
                    $entryId,
                    $watchlistId,
                    $accountId
                );

                $stmt->execute();
                $stmt->close();

                setFlash('Item removed from watchlist.');

                break;

            default:
                http_response_code(400);
                exit('Invalid action.');
        }
    } catch (InvalidArgumentException $error) {
        setFlash($error->getMessage(), 'error');

    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1062) {
            setFlash(
                'This item is already watched in that market.',
                'error'
            );
        } else {
            throw $error;
        }
    }

    redirect($returnUrl);
}

$search = is_string($_GET['search'] ?? null)
    ? trim(substr($_GET['search'], 0, 255))
    : '';

$searchResults = [];

if ($search !== '') {
    if (ctype_digit($search)) {
        $stmt = $connection->prepare(
            'SELECT item_id, name, icon_url
             FROM items
             WHERE item_id = ?
             LIMIT 50'
        );

        $stmt->bind_param('s', $search);
    } else {
        $pattern = '%' . $search . '%';

        $stmt = $connection->prepare(
            'SELECT item_id, name, icon_url
             FROM items
             WHERE name LIKE ?
             ORDER BY name
             LIMIT 50'
        );

        $stmt->bind_param('s', $pattern);
    }

    $stmt->execute();

    $searchResults = $stmt->get_result()
        ->fetch_all(MYSQLI_ASSOC);

    $stmt->close();
}

$stmt = $connection->prepare(
    'SELECT wi.watchlist_item_id,
            wi.item_id,
            wi.market_id,
            wi.buy_target,
            wi.sell_target,
            wi.notes,
            i.name,
            i.icon_url,
            r.name AS ruleset,
            a.name AS auction_house,
            a.auction_house_id
     FROM watchlist_items wi
     JOIN watchlists w
         ON wi.watchlist_id = w.watchlist_id
     JOIN items i
         ON wi.item_id = i.item_id
     JOIN markets m
         ON wi.market_id = m.market_id
     JOIN rulesets r
         ON m.ruleset_id = r.ruleset_id
     JOIN auction_houses a
         ON m.auction_house_id = a.auction_house_id
     WHERE wi.watchlist_id = ?
       AND w.user_id = ?
     ORDER BY i.name, wi.item_id'
);

$stmt->bind_param('ii', $watchlistId, $accountId);
$stmt->execute();

$entries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();

/*
 * Obtain the lowest listed price across item variants
 * in the latest snapshot of each listing type.
 */
$priceStmt = $connection->prepare(
    'SELECT MIN(st.min_price) AS minimum_price
     FROM item_variants v
     JOIN market_statistics st
         ON v.variant_id = st.variant_id
     JOIN market_snapshots s
         ON st.snapshot_id = s.snapshot_id
     WHERE v.item_id = ?
       AND s.market_id = ?
       AND s.source_modified_at = (
           SELECT MAX(latest.source_modified_at)
           FROM market_snapshots latest
           WHERE latest.market_id = s.market_id
             AND latest.listing_type = s.listing_type
       )'
);

foreach ($entries as &$entry) {
    $itemId = (int) $entry['item_id'];
    $marketId = (int) $entry['market_id'];

    $priceStmt->bind_param('ii', $itemId, $marketId);
    $priceStmt->execute();

    $price = $priceStmt->get_result()->fetch_assoc();

    $entry['minimum_price'] = $price['minimum_price'];
}

unset($entry);

$priceStmt->close();

$pageTitle = $watchlist['name'];

require __DIR__ . '/includes/header.php';
?>

<p><a href="/watchlists.php">Return to watchlists</a></p>

<section class="panel">

    <h2>Find an item</h2>

    <form method="get" action="/watchlist.php">

        <input type="hidden" name="id"
               value="<?= escape($watchlistId) ?>">

        <label for="search">Item name or ID</label>

        <input type="search" id="search" name="search"
               maxlength="255"
               value="<?= escape($search) ?>"
               required>

        <button type="submit">Search</button>

    </form>

    <?php if ($search !== ''): ?>

        <?php if ($searchResults === []): ?>

            <p>No matching items found.</p>

        <?php else: ?>

            <form method="post"
                  action="<?= escape($returnUrl) ?>">

                <input type="hidden" name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <input type="hidden" name="action" value="add">

                <div class="filter-grid">

                    <div class="form-group">

                        <label for="item_id">Item</label>

                        <select id="item_id" name="item_id" required>

                            <?php foreach ($searchResults as $item): ?>

                                <option value="<?= escape($item['item_id']) ?>">
                                    <?= escape(
                                        itemName($item)
                                        . ' (#'
                                        . $item['item_id']
                                        . ')'
                                    ) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="market">Market</label>

                        <select id="market" name="market">

                            <?php foreach ($markets as $market): ?>

                                <option value="<?= escape($market['market_id']) ?>"
                                    <?= (int) $market['market_id'] === $preferredMarket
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

                        <label for="buy_target">Buy target (gold)</label>

                        <input type="number" id="buy_target"
                               name="buy_target" min="0"
                               max="1000000000.9999"
                               step="0.0001">

                    </div>

                    <div class="form-group">

                        <label for="sell_target">Sell target (gold)</label>

                        <input type="number" id="sell_target"
                               name="sell_target" min="0"
                               max="1000000000.9999"
                               step="0.0001">

                    </div>

                </div>

                <div class="form-group">

                    <label for="notes">Notes</label>

                    <textarea id="notes" name="notes"
                              maxlength="500"></textarea>

                </div>

                <button type="submit">Add to watchlist</button>

            </form>

        <?php endif; ?>

    <?php endif; ?>

</section>

<section class="panel">

    <h2>Watched items</h2>

    <p class="muted">
        Targets are compared against the lowest listed unit
        price across all variants of an item.
        They do not represent completed sales.
    </p>

    <?php if ($entries === []): ?>

        <p>No items have been added to this watchlist.</p>

    <?php else: ?>

        <?php foreach ($entries as $entry): ?>

            <section class="panel">

                <h3>

                    <?php if ($entry['icon_url'] !== null): ?>

                        <img src="<?= escape($entry['icon_url']) ?>"
                             class="item-icon" alt="">

                    <?php endif; ?>

                    <?= escape(itemName($entry)) ?>

                </h3>

                <p>Item ID: <?= escape($entry['item_id']) ?></p>

                <p>
                    <?= escape($entry['ruleset']) ?> —
                    <?= escape($entry['auction_house']) ?>
                    (#<?= escape($entry['auction_house_id']) ?>)
                </p>

                <p>
                    Current minimum:
                    <?= escape(formatMoney($entry['minimum_price'])) ?>
                </p>

                <?php if ($entry['minimum_price'] !== null): ?>

                    <?php if (
                        $entry['buy_target'] !== null &&
                        (float) $entry['minimum_price']
                            <= (float) $entry['buy_target']
                    ): ?>

                        <p class="success">Buy target reached.</p>

                    <?php endif; ?>

                    <?php if (
                        $entry['sell_target'] !== null &&
                        (float) $entry['minimum_price']
                            >= (float) $entry['sell_target']
                    ): ?>

                        <p class="success">Sell target reached.</p>

                    <?php endif; ?>

                <?php else: ?>

                    <p class="muted">No current priced listings.</p>

                <?php endif; ?>

                <p>

                    <a href="/market.php?<?= escape(http_build_query([
                        'market' => $entry['market_id'],
                        'type' => 'commodity',
                        'search' => $entry['item_id']
                    ])) ?>">View commodities</a>

                    |

                    <a href="/market.php?<?= escape(http_build_query([
                        'market' => $entry['market_id'],
                        'type' => 'auction',
                        'search' => $entry['item_id']
                    ])) ?>">View regular auctions</a>

                </p>

                <form method="post"
                      action="<?= escape($returnUrl) ?>">

                    <input type="hidden" name="csrf_token"
                           value="<?= escape(csrfToken()) ?>">

                    <input type="hidden" name="action" value="update">

                    <input type="hidden" name="entry_id"
                           value="<?= escape($entry['watchlist_item_id']) ?>">

                    <div class="filter-grid">

                        <div class="form-group">

                            <label>
                                Buy target (gold)

                                <input type="number" name="buy_target"
                                       min="0" max="1000000000.9999"
                                       step="0.0001"
                                       value="<?= escape(
                                           targetInput($entry['buy_target'])
                                       ) ?>">
                            </label>

                        </div>

                        <div class="form-group">

                            <label>
                                Sell target (gold)

                                <input type="number" name="sell_target"
                                       min="0" max="1000000000.9999"
                                       step="0.0001"
                                       value="<?= escape(
                                           targetInput($entry['sell_target'])
                                       ) ?>">
                            </label>

                        </div>

                    </div>

                    <div class="form-group">

                        <label>
                            Notes

                            <textarea name="notes"
                                      maxlength="500"><?= escape(
                                          $entry['notes']
                                      ) ?></textarea>
                        </label>

                    </div>

                    <button type="submit">Save changes</button>

                </form>

                <form method="post"
                      action="<?= escape($returnUrl) ?>"
                      onsubmit="return confirm('Remove this item?')">

                    <input type="hidden" name="csrf_token"
                           value="<?= escape(csrfToken()) ?>">

                    <input type="hidden" name="action" value="delete">

                    <input type="hidden" name="entry_id"
                           value="<?= escape($entry['watchlist_item_id']) ?>">

                    <button type="submit">Remove item</button>

                </form>

            </section>

        <?php endforeach; ?>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
