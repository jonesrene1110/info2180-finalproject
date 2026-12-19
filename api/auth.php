<?php
session_start();
require __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$token = $_POST['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_token']) || !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {
    $_SESSION['login_error'] = 'Your session expired. Please try again.';
    header('Location: ../login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    $_SESSION['login_error'] = 'Enter a valid email address and password.';
    header('Location: ../login.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, firstname, lastname, email, password, Role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $_SESSION['login_error'] = 'Unable to sign in right now. Please try again.';
    header('Location: ../login.php');
    exit;
}

$validPassword = false;
if ($user) {
    $stored = (string)$user['password'];
    // New accounts use password_hash(). Existing schema.sql administrator uses SHA-256.
    if (password_verify($password, $stored)) {
        $validPassword = true;
    } elseif (preg_match('/^[a-f0-9]{64}$/i', $stored) && hash_equals(strtolower($stored), hash('sha256', $password))) {
        $validPassword = true;
        // Upgrade the legacy SHA-256 password to PHP's password_hash format.
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upgrade = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $upgrade->execute([$newHash, $user['id']]);
    }
}

if (!$user || !$validPassword) {
    $_SESSION['login_error'] = 'Incorrect email address or password.';
    header('Location: ../login.php');
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['firstname'] = $user['firstname'];
$_SESSION['lastname'] = $user['lastname'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['Role'];
// Rotate the CSRF token after authentication.
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

header('Location: ../dashboard.php');
exit;
