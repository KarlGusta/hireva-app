
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

/**
 * Check whether a user is logged in.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Require an authenticated user.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /hireva-app/login.php');
        exit;
    }
}

/**
 * Get the currently logged-in user.
 */
function current_user(): ?array
{
    global $pdo;

    if (!is_logged_in()) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT id, name, email, role
         FROM users
         WHERE id = ?
         LIMIT 1"
    );

    $stmt->execute([$_SESSION['user_id']]);

    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

/**
 * Register a new user.
 */
function register_user(
    string $name,
    string $email,
    string $password
): array {
    global $pdo;

    $name = trim($name);
    $email = strtolower(trim($email));

    if ($name === '' || strlen($name) > 150) {
        return [
            'success' => false,
            'message' => 'Please enter a valid name.'
        ];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        return [
            'success' => false,
            'message' => 'Please enter a valid email address.'
        ];
    }

    if (strlen($password) < 8) {
        return [
            'success' => false,
            'message' => 'Password must contain at least 8 characters.'
        ];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE email = ? LIMIT 1"
        );

        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $pdo->rollBack();

            return [
                'success' => false,
                'message' => 'An account with this email already exists.'
            ];
        }

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $stmt = $pdo->prepare(
            "INSERT INTO users (name, email, password)
             VALUES (?, ?, ?)"
        );

        $stmt->execute([
            $name,
            $email,
            $hashedPassword
        ]);

        $userId = (int) $pdo->lastInsertId();

        // Create the user's free subscription.
        $stmt = $pdo->prepare(
            "INSERT INTO subscriptions
             (user_id, plan, status, start_date)
             VALUES (?, 'free', 'active', NOW())"
        );

        $stmt->execute([$userId]);

        $pdo->commit();

        session_regenerate_id(true);

        $_SESSION['user_id'] = $userId;

        return [
            'success' => true,
            'message' => 'Your account has been created successfully.'
        ];

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        return [
            'success' => false,
            'message' => 'Registration failed. Please try again.'
        ];
    }
}

/**
 * Log in an existing user.
 */
function login_user(
    string $email,
    string $password
): array {
    global $pdo;

    $email = strtolower(trim($email));

    $stmt = $pdo->prepare(
        "SELECT id, password
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return [
            'success' => false,
            'message' => 'Invalid email address or password.'
        ];
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];

    return [
        'success' => true,
        'message' => 'Login successful.'
    ];
}

/**
 * Log out the current user.
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
