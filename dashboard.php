<?php
session_start();
// Not logged in? Send them to the login page (Section 3 builds login.php).
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$isAdmin = (($_SESSION['role'] ?? '') === 'Admin');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Dolphin CRM</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>

<body>
    <header class="topbar">
        <span class="logo" aria-hidden="true">&#128044;</span> Dolphin CRM
    </header>

    <div class="layout">
        <nav class="sidebar" aria-label="Main">
            <ul>
                <li><a href="dashboard.php" class="active">Home</a></li>
                <li><a href="add_contact.php">New Contact</a></li>
                <?php if ($isAdmin): ?>
                    <li><a href="users.php">Users</a></li>
                <?php endif; ?>
            </ul>
            <hr>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">Logout</button>
            </form>
        </nav>

        <main class="content">
            <div class="page-head">
                <h1>Dashboard</h1>
                <a class="btn-primary" href="add_contact.php">+ Add Contact</a>
            </div>
            <section class="card">
                <div class="filters" role="tablist" aria-label="Filter contacts">
                    <span class="filter-label">Filter By:</span>
                    <button type="button" class="filter active" data-filter="all">All</button>
                    <button type="button" class="filter" data-filter="sales">Sales Leads</button>
                    <button type="button" class="filter" data-filter="support">Support</button>
                    <button type="button" class="filter" data-filter="mine">Assigned to me</button>
                </div>

                <div class="table-wrap">
                    <table class="contacts">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Company</th>
                                <th>Type</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody id="contact-rows"></tbody>
                    </table>
                </div>
                <p id="status" class="status" role="status" aria-live="polite"></p>
            </section>
        </main>
    </div>

    <script src="assets/js/dashboard.js" data-ajax-rerun></script>
<script src="assets/js/ajax-nav.js"></script>
</body>

</html>
