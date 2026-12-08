<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Initializes the application session.
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) || (
        ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('BBX_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

/**
 * Returns the authenticated user's identifier.
 */
function currentUserId(): ?int
{
    startSession();

    return isset($_SESSION['user_id'])
        ? (int) $_SESSION['user_id']
        : null;
}

/**
 * Requires authentication before accessing protected pages.
 */
function requireLogin(): int
{
    $userId = currentUserId();

    if ($userId === null) {
        redirect('/login.php');
    }

    return $userId;
}

/**
 * Generates or retrieves the session CSRF token.
 */
function csrfToken(): string
{
    startSession();

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Validates a state-changing POST request.
 */
function requirePost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals(csrfToken(), $token)
    ) {
        http_response_code(403);
        exit('Invalid request token.');
    }
}

/**
 * Stores a message for the next request.
 */
function setFlash(string $message, string $type = 'success'): void
{
    startSession();

    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Retrieves and removes the current flash message.
 */
function getFlash(): ?array
{
    startSession();

    $flash = $_SESSION['flash'] ?? null;

    unset($_SESSION['flash']);

    return $flash;
}
