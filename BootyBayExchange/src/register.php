<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (currentUserId() !== null) {
    redirect('/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();

    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['confirmation'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/D', $username)) {
        setFlash(
            'Username must contain 3–50 letters, numbers or underscores.',
            'error'
        );

        redirect('/register.php');
    }

    if (
        strlen($email) > 254 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        setFlash('Enter a valid email address.', 'error');
        redirect('/register.php');
    }

    if (
        strlen($password) < 8 ||
        strlen($password) > 72 ||
        str_contains($password, "\0")
    ) {
        setFlash(
            'Password must contain between 8 and 72 bytes.',
            'error'
        );

        redirect('/register.php');
    }

    if ($password !== $confirmation) {
        setFlash('Passwords do not match.', 'error');
        redirect('/register.php');
    }

    $connection = db();

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $connection->begin_transaction();

    try {
        $stmt = $connection->prepare(
            'INSERT INTO users (
                username, email, password_hash
             ) VALUES (?, ?, ?)'
        );

        $stmt->bind_param(
            'sss',
            $username,
            $email,
            $hash
        );

        $stmt->execute();

        $newUserId = $connection->insert_id;

        $stmt->close();

        $stmt = $connection->prepare(
            'INSERT INTO user_preferences (user_id)
             VALUES (?)'
        );

        $stmt->bind_param('i', $newUserId);
        $stmt->execute();
        $stmt->close();

        $connection->commit();

    } catch (Throwable $error) {
        $connection->rollback();

        if (
            $error instanceof mysqli_sql_exception &&
            $error->getCode() === 1062
        ) {
            setFlash(
                'Username or email address already registered.',
                'error'
            );

            redirect('/register.php');
        }

        throw $error;
    }

    setFlash('Account created successfully. You may now log in.');

    redirect('/login.php');
}

$pageTitle = 'Register';

require __DIR__ . '/includes/header.php';
?>

<form method="post" action="/register.php" class="panel">

    <input type="hidden" name="csrf_token"
           value="<?= escape(csrfToken()) ?>">

    <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               minlength="3" maxlength="50"
               pattern="[a-zA-Z0-9_]+"
               autocomplete="username" required>
    </div>

    <div class="form-group">
        <label for="email">Email address</label>
        <input type="email" id="email" name="email"
               maxlength="254"
               autocomplete="email" required>
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               minlength="8" maxlength="72"
               autocomplete="new-password" required>
    </div>

    <div class="form-group">
        <label for="confirmation">Confirm password</label>
        <input type="password" id="confirmation"
               name="confirmation"
               minlength="8" maxlength="72"
               autocomplete="new-password" required>
    </div>

    <button type="submit">Create account</button>

    <p>Already registered? <a href="/login.php">Log in</a>.</p>

</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
