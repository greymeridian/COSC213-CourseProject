<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/market.php';

$accountId = requireLogin();
$connection = db();

$markets = getMarkets();

$marketIds = array_map(
    'intval',
    array_column($markets, 'market_id')
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $marketId = filter_input(
        INPUT_POST,
        'market',
        FILTER_VALIDATE_INT
    );

    if (($_POST['market'] ?? null) === '') {
        $marketId = null;
    } elseif (!in_array($marketId, $marketIds, true)) {
        setFlash('Invalid market selection.', 'error');
        redirect('/preferences.php');
    }

    $stmt = $connection->prepare(
        'INSERT INTO user_preferences (user_id, market_id)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE market_id = ?'
    );

    $stmt->bind_param(
        'iii',
        $accountId,
        $marketId,
        $marketId
    );

    $stmt->execute();
    $stmt->close();

    setFlash('Market preferences saved.');

    redirect('/preferences.php');
}

$preferredMarket = getPreferredMarket($accountId);

$pageTitle = 'Market Preferences';

require __DIR__ . '/includes/header.php';
?>

<form method="post" action="/preferences.php" class="panel">

    <input type="hidden" name="csrf_token"
           value="<?= escape(csrfToken()) ?>">

    <div class="form-group">

        <label for="market">Preferred market</label>

        <select id="market" name="market">

            <option value="">No preference</option>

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

    <p class="muted">
        Your preferred market will be selected automatically
        when opening the market browser.
    </p>

    <button type="submit">Save preferences</button>

</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
