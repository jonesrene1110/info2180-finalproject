<?php
session_start();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
if (($_SESSION['role'] ?? '') !== 'Admin') { http_response_code(403); exit('Access denied.'); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$message = $_SESSION['user_message'] ?? null;
unset($_SESSION['user_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add User | Dolphin CRM</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 760px">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Add New User</h1>
        <a class="btn btn-outline-secondary" href="users.php">Back to Users</a>
    </div>
    <?php if ($message): ?><div class="alert alert-<?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($message['text'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <div class="card shadow-sm"><div class="card-body p-4">
        <form method="post" action="api/users.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="row">
                <div class="col-md-6 mb-3"><label for="firstname" class="form-label">First name</label><input id="firstname" name="firstname" class="form-control" maxlength="100" required></div>
                <div class="col-md-6 mb-3"><label for="lastname" class="form-label">Last name</label><input id="lastname" name="lastname" class="form-control" maxlength="100" required></div>
            </div>
            <div class="mb-3"><label for="email" class="form-label">Email address</label><input id="email" name="email" type="email" class="form-control" maxlength="100" required></div>
            <div class="mb-3"><label for="password" class="form-label">Temporary password</label><input id="password" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password" required><div class="form-text">At least 8 characters, including uppercase, lowercase and a number.</div></div>
            <div class="mb-4"><label for="role" class="form-label">Role</label><select id="role" name="role" class="form-select"><option value="Member">Member</option><option value="Admin">Admin</option></select></div>
            <button type="submit" class="btn btn-primary">Create User</button>
            <a href="users.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div></div>
</div>
<script src="assets/js/ajax-nav.js"></script>
</body></html>
