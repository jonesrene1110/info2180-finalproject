<?php
session_start();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
if (($_SESSION['role'] ?? '') !== 'Admin') { http_response_code(403); exit('Access denied. Administrator privileges are required.'); }
require __DIR__ . '/config/db.php';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$message = $_SESSION['user_message'] ?? null;
unset($_SESSION['user_message']);
$stmt = $pdo->query('SELECT id, firstname, lastname, email, Role, created_at FROM users ORDER BY created_at DESC, id DESC');
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Users | Dolphin CRM</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head><body class="bg-light">
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div><h1 class="h3 mb-1">Users</h1><p class="text-muted mb-0">Manage Dolphin CRM accounts.</p></div>
        <div class="d-flex gap-2"><a href="dashboard.php" class="btn btn-outline-secondary">Dashboard</a><a href="new_user.php" class="btn btn-primary">+ Add User</a></div>
    </div>
    <?php if ($message): ?><div class="alert alert-<?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($message['text'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <div class="card shadow-sm"><div class="table-responsive"><table class="table table-striped table-hover mb-0">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Date created</th></tr></thead>
        <tbody>
        <?php if (!$users): ?><tr><td colspan="4" class="text-center py-4">No users found.</td></tr>
        <?php else: foreach ($users as $user): ?><tr>
            <td><?= htmlspecialchars(trim($user['firstname'] . ' ' . $user['lastname']), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($user['Role'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($user['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
        </tr><?php endforeach; endif; ?>
        </tbody>
    </table></div></div>
    <form method="post" action="logout.php" class="mt-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <button class="btn btn-outline-danger" type="submit">Logout</button>
    </form>
</div><script src="assets/js/ajax-nav.js"></script>
</body></html>
