<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Booty Bay Exchange';

require __DIR__ . '/includes/header.php';
?>

<section class="panel">
    <h2>World of Warcraft Forever Market Analytics</h2>

    <p>
        Explore live auction house inventories, compare item prices,
        analyze historical market trends and manage your trading activity.
    </p>

    <p><a href="/market.php">Browse the market</a></p>
</section>

<section class="panel">
    <h2>Trading Management</h2>

    <p>
        Create watchlists, establish purchase and sale targets,
        record transactions and monitor trading performance.
    </p>

    <?php if (currentUserId() !== null): ?>
        <p><a href="/dashboard.php">Open your dashboard</a></p>
    <?php else: ?>
        <p>
            <a href="/register.php">Create an account</a>
            or <a href="/login.php">log in</a> to manage your trades.
        </p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
