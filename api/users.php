<?php
session_start();
require __DIR__ . '/../config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'Admin') {
    http_response_code(403);
    exit('Access denied. Administrator privileges are required.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
$token = $_POST['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
    $_SESSION['user_message'] = ['type' => 'danger', 'text' => 'Your session expired. Please try again.'];
    header('Location: ../new_user.php');
    exit;
}

$firstname = trim($_POST['firstname'] ?? '');
$lastname = trim($_POST['lastname'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? 'Member';

$errors = [];
if ($firstname === '' || mb_strlen($firstname) > 100) $errors[] = 'Enter a first name of no more than 100 characters.';
if ($lastname === '' || mb_strlen($lastname) > 100) $errors[] = 'Enter a last name of no more than 100 characters.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $errors[] = 'Enter a valid email address of no more than 100 characters.';
if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) $errors[] = 'Password must be at least 8 characters and include an uppercase letter, lowercase letter and number.';
if (!in_array($role, ['Admin', 'Member'], true)) $errors[] = 'Select a valid user role.';

if ($errors) {
    $_SESSION['user_message'] = ['type' => 'danger', 'text' => implode(' ', $errors)];
    header('Location: ../new_user.php');
    exit;
}

try {
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        $_SESSION['user_message'] = ['type' => 'danger', 'text' => 'That email address is already registered.'];
        header('Location: ../new_user.php');
        exit;
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO users (firstname, lastname, email, password, Role, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $insert->execute([$firstname, $lastname, $email, $hash, $role]);
    $_SESSION['user_message'] = ['type' => 'success', 'text' => 'User created successfully.'];
    header('Location: ../users.php');
    exit;
} catch (PDOException $e) {
    // Handles a duplicate email race as well as other database errors without exposing details.
    $_SESSION['user_message'] = ['type' => 'danger', 'text' => 'Could not create the user. Check that the email is unique and try again.'];
    header('Location: ../new_user.php');
    exit;
}
