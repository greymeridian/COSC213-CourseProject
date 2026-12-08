<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$accountId = requireLogin();
$connection = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $action = $_POST['action'] ?? '';

    $watchlistId = filter_input(
        INPUT_POST,
        'watchlist_id',
        FILTER_VALIDATE_INT
    );

    $name = is_string($_POST['name'] ?? null)
        ? trim($_POST['name'])
        : '';

    if (in_array($action, ['create', 'rename'], true)) {
        if ($name === '' || strlen($name) > 100) {
            setFlash(
                'Enter a watchlist name of up to 100 bytes.',
                'error'
            );

            redirect('/watchlists.php');
        }
    }

    try {
        switch ($action) {
            case 'create':
                $stmt = $connection->prepare(
                    'INSERT INTO watchlists (user_id, name)
                     VALUES (?, ?)'
                );

                $stmt->bind_param('is', $accountId, $name);
                $stmt->execute();

                $newId = $connection->insert_id;

                $stmt->close();

                setFlash('Watchlist created.');

                redirect('/watchlist.php?id=' . $newId);

            case 'rename':
            case 'delete':
                if (!$watchlistId || $watchlistId < 1) {
                    http_response_code(400);
                    exit('Invalid watchlist.');
                }

                $stmt = $connection->prepare(
                    'SELECT watchlist_id
                     FROM watchlists
                     WHERE watchlist_id = ?
                       AND user_id = ?'
                );

                $stmt->bind_param(
                    'ii',
                    $watchlistId,
                    $accountId
                );

                $stmt->execute();

                $owned = $stmt->get_result()->fetch_assoc();

                $stmt->close();

                if ($owned === null) {
                    http_response_code(404);
                    exit('Watchlist not found.');
                }

                if ($action === 'rename') {
                    $stmt = $connection->prepare(
                        'UPDATE watchlists
                         SET name = ?
                         WHERE watchlist_id = ?
                           AND user_id = ?'
                    );

                    $stmt->bind_param(
                        'sii',
                        $name,
                        $watchlistId,
                        $accountId
                    );
                } else {
                    $stmt = $connection->prepare(
                        'DELETE FROM watchlists
                         WHERE watchlist_id = ?
                           AND user_id = ?'
                    );

                    $stmt->bind_param(
                        'ii',
                        $watchlistId,
                        $accountId
                    );
                }

                $stmt->execute();
                $stmt->close();

                setFlash(
                    $action === 'rename'
                        ? 'Watchlist renamed.'
                        : 'Watchlist deleted.'
                );

                break;

            default:
                http_response_code(400);
                exit('Invalid action.');
        }
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1062) {
            setFlash(
                'A watchlist with that name already exists.',
                'error'
            );

            redirect('/watchlists.php');
        }

        throw $error;
    }

    redirect('/watchlists.php');
}

$stmt = $connection->prepare(
    'SELECT w.watchlist_id,
            w.name,
            w.created_at,
            COUNT(wi.watchlist_item_id) AS item_count
     FROM watchlists w
     LEFT JOIN watchlist_items wi
         ON w.watchlist_id = wi.watchlist_id
     WHERE w.user_id = ?
     GROUP BY w.watchlist_id, w.name, w.created_at
     ORDER BY w.name'
);

$stmt->bind_param('i', $accountId);
$stmt->execute();

$watchlists = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();

$pageTitle = 'Watchlists';

require __DIR__ . '/includes/header.php';
?>

<section class="panel">

    <h2>Create watchlist</h2>

    <form method="post" action="/watchlists.php">

        <input type="hidden" name="csrf_token"
               value="<?= escape(csrfToken()) ?>">

        <input type="hidden" name="action" value="create">

        <label for="name">Watchlist name</label>

        <input type="text" id="name" name="name"
               maxlength="100" required>

        <button type="submit">Create</button>

    </form>

</section>

<section class="panel">

    <h2>Your watchlists</h2>

    <?php if ($watchlists === []): ?>

        <p>You have not created any watchlists.</p>

    <?php else: ?>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th scope="col">Watchlist</th>
                        <th scope="col">Items</th>
                        <th scope="col">Created (UTC)</th>
                        <th scope="col">Rename</th>
                        <th scope="col">Delete</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($watchlists as $watchlist): ?>

                        <tr>
                            <td>
                                <a href="/watchlist.php?id=<?= escape(
                                    $watchlist['watchlist_id']
                                ) ?>">
                                    <?= escape($watchlist['name']) ?>
                                </a>
                            </td>

                            <td>
                                <?= number_format(
                                    (int) $watchlist['item_count']
                                ) ?>
                            </td>

                            <td>
                                <?= escape($watchlist['created_at']) ?>
                            </td>

                            <td>
                                <form method="post"
                                      action="/watchlists.php">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escape(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="rename">

                                    <input type="hidden"
                                           name="watchlist_id"
                                           value="<?= escape(
                                               $watchlist['watchlist_id']
                                           ) ?>">

                                    <input type="text"
                                           name="name"
                                           aria-label="Watchlist name"
                                           maxlength="100"
                                           value="<?= escape(
                                               $watchlist['name']
                                           ) ?>"
                                           required>

                                    <button type="submit">Rename</button>

                                </form>
                            </td>

                            <td>
                                <form method="post"
                                      action="/watchlists.php"
                                      onsubmit="return confirm('Delete this watchlist and all its items?')">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escape(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="delete">

                                    <input type="hidden"
                                           name="watchlist_id"
                                           value="<?= escape(
                                               $watchlist['watchlist_id']
                                           ) ?>">

                                    <button type="submit">Delete</button>

                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>

        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
