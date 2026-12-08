<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (currentUserId() !== null) {
    redirect('/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (
        $username === '' ||
        strlen($username) > 50 ||
        $password === '' ||
        strlen($password) > 72 ||
        str_contains($password, "\0")
    ) {
        setFlash('Invalid username or password.', 'error');
        redirect('/login.php');
    }

    $connection = db();

    $stmt = $connection->prepare(
        'SELECT user_id, username, password_hash
         FROM users
         WHERE username = ?'
    );

    $stmt->bind_param('s', $username);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (
        $user === null ||
        !password_verify($password, $user['password_hash'])
    ) {
        setFlash('Invalid username or password.', 'error');
        redirect('/login.php');
    }

    if (
        password_needs_rehash(
            $user['password_hash'],
            PASSWORD_DEFAULT
        )
    ) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $accountId = (int) $user['user_id'];

        $stmt = $connection->prepare(
            'UPDATE users
             SET password_hash = ?
             WHERE user_id = ?'
        );

        $stmt->bind_param('si', $hash, $accountId);
        $stmt->execute();
        $stmt->close();
    }

    session_regenerate_id(true);

    $_SESSION = [];

    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['username'] = $user['username'];

    setFlash('Welcome back, ' . $user['username'] . '.');

    redirect('/dashboard.php');
}

$pageTitle = 'Log in';

require __DIR__ . '/includes/header.php';
?>

<form method="post" action="/login.php" class="panel">

    <input type="hidden" name="csrf_token"
           value="<?= escape(csrfToken()) ?>">

    <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               maxlength="50"
               autocomplete="username" required>
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               maxlength="72"
               autocomplete="current-password" required>
    </div>

    <button type="submit">Log in</button>

    <p>No account? <a href="/register.php">Register</a>.</p>

</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
