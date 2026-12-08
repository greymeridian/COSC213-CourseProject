<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/market.php';
require_once __DIR__ . '/includes/ledger.php';
require_once __DIR__ . '/includes/attachments.php';

$accountId = requireLogin();
$connection = db();

$tradeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (isset($_GET['id']) && (!$tradeId || $tradeId < 1)) {
    http_response_code(400);
    exit('Invalid transaction.');
}

$markets = getMarkets();
$marketIds = array_map('intval', array_column($markets, 'market_id'));

$trade = [
    'item_id' => '',
    'market_id' => getPreferredMarket($accountId) ?? 19,
    'trade_type' => 'purchase',
    'quantity' => 1,
    'unit_price' => 0,
    'fees' => 0,
    'traded_at' => gmdate('Y-m-d H:i:s'),
    'notes' => ''
];

if ($tradeId) {
    $stmt = $connection->prepare(
        'SELECT * FROM trades
         WHERE trade_id = ? AND user_id = ?'
    );

    $stmt->bind_param('ii', $tradeId, $accountId);
    $stmt->execute();

    $trade = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($trade === null) {
        http_response_code(404);
        exit('Transaction not found.');
    }
}

$returnUrl = '/trade.php' . ($tradeId ? '?id=' . $tradeId : '');

/**
 * Converts decimal gold into integer copper.
 */
function parseTradeMoney(mixed $value): int
{
    if (
        !is_string($value) ||
        !preg_match('/^\d{1,7}(?:\.\d{1,4})?$/D', $value)
    ) {
        throw new InvalidArgumentException('Invalid monetary amount.');
    }

    $parts = explode('.', $value, 2);

    $gold = (int) $parts[0];
    $fraction = (int) str_pad($parts[1] ?? '', 4, '0');

    if ($gold > 1000000) {
        throw new InvalidArgumentException(
            'Monetary amount exceeds the supported limit.'
        );
    }

    return toCopper(
        $gold,
        intdiv($fraction, 100),
        $fraction % 100
    );
}

function tradeMoneyInput(int|string $value): string
{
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

    try {
        switch ($action) {
            case 'save':
                $itemId = filter_input(
                    INPUT_POST,
                    'item_id',
                    FILTER_VALIDATE_INT
                );

                $marketId = filter_input(
                    INPUT_POST,
                    'market_id',
                    FILTER_VALIDATE_INT
                );

                $quantity = filter_input(
                    INPUT_POST,
                    'quantity',
                    FILTER_VALIDATE_INT
                );

                $tradeType = $_POST['trade_type'] ?? '';

                if (
                    !$itemId ||
                    $itemId < 1 ||
                    !in_array($marketId, $marketIds, true) ||
                    !$quantity ||
                    $quantity < 1 ||
                    $quantity > 100000 ||
                    !in_array($tradeType, ['purchase', 'sale'], true)
                ) {
                    throw new InvalidArgumentException(
                        'Invalid item, market, quantity or transaction type.'
                    );
                }

                $unitPrice = parseTradeMoney(
                    $_POST['unit_price'] ?? ''
                );

                $fees = parseTradeMoney(
                    $_POST['fees'] ?? '0'
                );

                $notes = is_string($_POST['notes'] ?? null)
                    ? trim($_POST['notes'])
                    : '';

                if (strlen($notes) > 5000) {
                    throw new InvalidArgumentException(
                        'Notes must not exceed 5000 bytes.'
                    );
                }

                $dateInput = $_POST['traded_at'] ?? '';

                $date = is_string($dateInput)
                    ? DateTimeImmutable::createFromFormat(
                        '!Y-m-d\TH:i',
                        $dateInput,
                        new DateTimeZone('UTC')
                    )
                    : false;

                if (
                    $date === false ||
                    $date->format('Y-m-d\TH:i') !== $dateInput
                ) {
                    throw new InvalidArgumentException(
                        'Invalid transaction date.'
                    );
                }

                $tradedAt = $date->format('Y-m-d H:i:s');

                $stmt = $connection->prepare(
                    'SELECT item_id FROM items WHERE item_id = ?'
                );

                $stmt->bind_param('i', $itemId);
                $stmt->execute();

                $itemExists = $stmt->get_result()->fetch_assoc();

                $stmt->close();

                if ($itemExists === null) {
                    throw new InvalidArgumentException(
                        'Item not found in the market database.'
                    );
                }

                if ($tradeId) {
                    $stmt = $connection->prepare(
                        'UPDATE trades
                         SET item_id = ?,
                             market_id = ?,
                             trade_type = ?,
                             quantity = ?,
                             unit_price = ?,
                             fees = ?,
                             traded_at = ?,
                             notes = ?
                         WHERE trade_id = ?
                           AND user_id = ?'
                    );

                    $stmt->bind_param(
                        'iisiiissii',
                        $itemId,
                        $marketId,
                        $tradeType,
                        $quantity,
                        $unitPrice,
                        $fees,
                        $tradedAt,
                        $notes,
                        $tradeId,
                        $accountId
                    );
                } else {
                    $stmt = $connection->prepare(
                        'INSERT INTO trades (
                            user_id,
                            item_id,
                            market_id,
                            trade_type,
                            quantity,
                            unit_price,
                            fees,
                            traded_at,
                            notes
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );

                    $stmt->bind_param(
                        'iiisiiiss',
                        $accountId,
                        $itemId,
                        $marketId,
                        $tradeType,
                        $quantity,
                        $unitPrice,
                        $fees,
                        $tradedAt,
                        $notes
                    );
                }

                $stmt->execute();

                if (!$tradeId) {
                    $tradeId = $connection->insert_id;
                }

                $stmt->close();

                setFlash('Transaction saved.');

                redirect('/trade.php?id=' . $tradeId);

            case 'delete':
                if (!$tradeId) {
                    throw new InvalidArgumentException(
                        'Transaction not found.'
                    );
                }

                $connection->begin_transaction();

                try {
                    $stmt = $connection->prepare(
                        'SELECT trade_id FROM trades
                         WHERE trade_id = ? AND user_id = ?
                         FOR UPDATE'
                    );

                    $stmt->bind_param('ii', $tradeId, $accountId);
                    $stmt->execute();

                    $owned = $stmt->get_result()->fetch_assoc();

                    $stmt->close();

                    if ($owned === null) {
                        throw new InvalidArgumentException(
                            'Transaction not found.'
                        );
                    }

                    $attachments = getTradeAttachments(
                        $accountId,
                        $tradeId
                    );

                    $stmt = $connection->prepare(
                        'DELETE FROM trades
                         WHERE trade_id = ? AND user_id = ?'
                    );

                    $stmt->bind_param('ii', $tradeId, $accountId);
                    $stmt->execute();

                    $stmt->close();

                    $connection->commit();
                } catch (Throwable $error) {
                    $connection->rollback();

                    throw $error;
                }

                foreach ($attachments as $attachment) {
                    removeAttachmentFile($attachment['file_path']);
                }

                setFlash('Transaction deleted.');

                redirect('/trades.php');

            case 'upload':
                if (!$tradeId) {
                    throw new InvalidArgumentException(
                        'Save the transaction before uploading screenshots.'
                    );
                }

                storeAttachment(
                    $accountId,
                    $tradeId,
                    $_FILES['screenshot'] ?? []
                );

                setFlash('Screenshot uploaded.');

                break;

            case 'delete_attachment':
                $attachmentId = filter_input(
                    INPUT_POST,
                    'attachment_id',
                    FILTER_VALIDATE_INT
                );

                if (!$tradeId || !$attachmentId || $attachmentId < 1) {
                    throw new InvalidArgumentException(
                        'Invalid attachment.'
                    );
                }

                deleteAttachment(
                    $accountId,
                    $tradeId,
                    $attachmentId
                );

                setFlash('Screenshot removed.');

                break;

            default:
                http_response_code(400);
                exit('Invalid action.');
        }
    } catch (InvalidArgumentException $error) {
        setFlash($error->getMessage(), 'error');
    }

    redirect($returnUrl);
}

$search = is_string($_GET['search'] ?? null)
    ? trim(substr($_GET['search'], 0, 255))
    : '';

$items = [];

if ($search !== '') {
    if (ctype_digit($search)) {
        $stmt = $connection->prepare(
            'SELECT item_id, name FROM items
             WHERE item_id = ? LIMIT 50'
        );

        $stmt->bind_param('s', $search);
    } else {
        $pattern = '%' . $search . '%';

        $stmt = $connection->prepare(
            'SELECT item_id, name FROM items
             WHERE name LIKE ?
             ORDER BY name LIMIT 50'
        );

        $stmt->bind_param('s', $pattern);
    }

    $stmt->execute();

    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $item) {
        $items[$item['item_id']] = $item;
    }

    $stmt->close();
}

if ($trade['item_id'] !== '') {
    $itemId = (int) $trade['item_id'];

    $stmt = $connection->prepare(
        'SELECT item_id, name FROM items WHERE item_id = ?'
    );

    $stmt->bind_param('i', $itemId);
    $stmt->execute();

    $selectedItem = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($selectedItem !== null) {
        $items[$itemId] = $selectedItem;
    }
}

$attachments = $tradeId
    ? getTradeAttachments($accountId, $tradeId)
    : [];

$pageTitle = $tradeId ? 'Edit Transaction' : 'Record Transaction';

require __DIR__ . '/includes/header.php';
?>

<p><a href="/trades.php">Return to trading ledger</a></p>

<section class="panel">

    <h2>Find item</h2>

    <form method="get" action="/trade.php">

        <?php if ($tradeId): ?>
            <input type="hidden" name="id"
                   value="<?= escape($tradeId) ?>">
        <?php endif; ?>

        <label for="search">Item name or ID</label>

        <input type="search" id="search" name="search"
               maxlength="255"
               value="<?= escape($search) ?>" required>

        <button type="submit">Search</button>

    </form>

    <?php if ($search !== '' && $items === []): ?>
        <p>No matching items found.</p>
    <?php endif; ?>

</section>

<form method="post" action="<?= escape($returnUrl) ?>"
      class="panel">

    <input type="hidden" name="csrf_token"
           value="<?= escape(csrfToken()) ?>">

    <input type="hidden" name="action" value="save">

    <div class="filter-grid">

        <div class="form-group">

            <label for="item_id">Item</label>

            <select id="item_id" name="item_id" required>

                <option value="">Search for an item first</option>

                <?php foreach ($items as $item): ?>

                    <option value="<?= escape($item['item_id']) ?>"
                        <?= (int) $item['item_id'] ===
                            (int) $trade['item_id'] ? 'selected' : '' ?>>

                        <?= escape(itemName($item)
                            . ' (#' . $item['item_id'] . ')') ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="form-group">

            <label for="market_id">Market</label>

            <select id="market_id" name="market_id" required>

                <?php foreach ($markets as $market): ?>

                    <option value="<?= escape($market['market_id']) ?>"
                        <?= (int) $market['market_id'] ===
                            (int) $trade['market_id'] ? 'selected' : '' ?>>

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

            <label for="trade_type">Transaction type</label>

            <select id="trade_type" name="trade_type">

                <option value="purchase"
                    <?= $trade['trade_type'] === 'purchase'
                        ? 'selected' : '' ?>>Purchase</option>

                <option value="sale"
                    <?= $trade['trade_type'] === 'sale'
                        ? 'selected' : '' ?>>Sale</option>

            </select>

        </div>

        <div class="form-group">

            <label for="quantity">Quantity</label>

            <input type="number" id="quantity" name="quantity"
                   min="1" max="100000" step="1"
                   value="<?= escape($trade['quantity']) ?>" required>

        </div>

        <div class="form-group">

            <label for="unit_price">Unit price (gold)</label>

            <input type="number" id="unit_price" name="unit_price"
                   min="0" max="1000000.9999" step="0.0001"
                   value="<?= escape(
                       tradeMoneyInput($trade['unit_price'])
                   ) ?>" required>

        </div>

        <div class="form-group">

            <label for="fees">Total transaction fees (gold)</label>

            <input type="number" id="fees" name="fees"
                   min="0" max="1000000.9999" step="0.0001"
                   value="<?= escape(
                       tradeMoneyInput($trade['fees'])
                   ) ?>" required>

        </div>

        <div class="form-group">

            <label for="traded_at">Transaction date and time (UTC)</label>

            <input type="datetime-local" id="traded_at"
                   name="traded_at"
                   value="<?= escape(
                       str_replace(
                           ' ',
                           'T',
                           substr($trade['traded_at'], 0, 16)
                       )
                   ) ?>" required>

        </div>

    </div>

    <div class="form-group">

        <label for="notes">Notes</label>

        <textarea id="notes" name="notes"
                  maxlength="5000"><?= escape($trade['notes']) ?></textarea>

    </div>

    <button type="submit">Save transaction</button>

</form>

<?php if ($tradeId): ?>

    <section class="panel">

        <h2>Screenshots</h2>

        <form method="post"
              action="<?= escape($returnUrl) ?>"
              enctype="multipart/form-data">

            <input type="hidden" name="csrf_token"
                   value="<?= escape(csrfToken()) ?>">

            <input type="hidden" name="action" value="upload">

            <label for="screenshot">Upload screenshot</label>

            <input type="file" id="screenshot" name="screenshot"
                   accept="image/png,image/jpeg,image/webp" required>

            <button type="submit">Upload</button>

        </form>

        <p class="muted">PNG, JPEG or WebP. Maximum 2 MB per file.</p>

        <?php foreach ($attachments as $attachment): ?>

            <section class="panel">

                <p>

                    <a href="/attachment.php?id=<?= escape(
                        $attachment['attachment_id']
                    ) ?>" target="_blank" rel="noopener">

                        <?= escape($attachment['original_name']) ?>

                    </a>

                </p>

                <p>
                    <?= number_format(
                        (int) $attachment['file_size'] / 1024,
                        1
                    ) ?> KB
                </p>

                <form method="post"
                      action="<?= escape($returnUrl) ?>"
                      onsubmit="return confirm('Remove this screenshot?')">

                    <input type="hidden" name="csrf_token"
                           value="<?= escape(csrfToken()) ?>">

                    <input type="hidden" name="action"
                           value="delete_attachment">

                    <input type="hidden" name="attachment_id"
                           value="<?= escape($attachment['attachment_id']) ?>">

                    <button type="submit">Remove screenshot</button>

                </form>

            </section>

        <?php endforeach; ?>

    </section>

    <section class="panel">

        <h2>Delete transaction</h2>

        <form method="post"
              action="<?= escape($returnUrl) ?>"
              onsubmit="return confirm('Delete this transaction and its screenshots?')">

            <input type="hidden" name="csrf_token"
                   value="<?= escape(csrfToken()) ?>">

            <input type="hidden" name="action" value="delete">

            <button type="submit">Delete transaction</button>

        </form>

    </section>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
