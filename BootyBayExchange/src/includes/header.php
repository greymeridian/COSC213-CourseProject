<?php

require_once __DIR__ . '/bootstrap.php';

$pageTitle = $pageTitle ?? 'Home';
$userId = currentUserId();
$flash = getFlash();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($pageTitle) ?> | Booty Bay Exchange</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>

<header class="site-header">
    <div class="container">
        <a class="site-title" href="/">Booty Bay Exchange</a>
        <p class="tagline">Time is money, friend!</p>

        <nav aria-label="Main navigation">
            <a href="/">Home</a>
            <a href="/market.php">Market</a>

            <?php if ($userId !== null): ?>
                <a href="/dashboard.php">Dashboard</a>
                <a href="/watchlists.php">Watchlists</a>
                <a href="/trades.php">Trading Ledger</a>
                <a href="/preferences.php">Preferences</a>

                <form method="post" action="/logout.php" class="inline-form">
                    <input type="hidden" name="csrf_token"
                           value="<?= escape(csrfToken()) ?>">
                    <button type="submit">Log out</button>
                </form>
            <?php else: ?>
                <a href="/login.php">Log in</a>
                <a href="/register.php">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container">

    <?php if ($flash !== null): ?>
        <div class="flash <?= escape($flash['type']) ?>" role="status">
            <?= escape($flash['message']) ?>
        </div>
    <?php endif; ?>

    <h1><?= escape($pageTitle) ?></h1>
