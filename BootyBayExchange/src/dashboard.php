<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$accountId = requireLogin();

$pageTitle = 'Dashboard';

require __DIR__ . '/includes/header.php';
?>

<section class="panel">
    <h2>Welcome, <?= escape($_SESSION['username']) ?></h2>

    <p>Manage your market research and trading activity.</p>
</section>

<section class="panel">
    <h2>Account tools</h2>

    <ul>
        <li><a href="/market.php">Market browser</a></li>
        <li><a href="/watchlists.php">Watchlists</a></li>
        <li><a href="/trades.php">Trading ledger</a></li>
        <li><a href="/preferences.php">Market preferences</a></li>
    </ul>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
