<?php
// GET api/contacts.php?filter=all|sales|support|mine
// Returns the contacts for the Dashboard as JSON. Used by assets/js/dashboard.js (AJAX).
session_start();
require __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

// Only logged-in users may see contacts.
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Please log in.']);
    exit;
}

// Whitelist the filter so user input never reaches the SQL text.
$filter = $_GET['filter'] ?? 'all';
$allowed = ['all', 'sales', 'support', 'mine'];
if (!in_array($filter, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Unknown filter.']);
    exit;
}

$sql    = 'SELECT id, title, firstname, lastname, email, company, type FROM contacts';
$params = [];

if ($filter === 'sales') {
    $sql .= ' WHERE type = ?';
    $params[] = 'Sales Lead';
} elseif ($filter === 'support') {
    $sql .= ' WHERE type = ?';
    $params[] = 'Support';
} elseif ($filter === 'mine') {
    $sql .= ' WHERE assigned_to = ?';
    $params[] = (int) $_SESSION['user_id'];
}

$sql .= ' ORDER BY firstname ASC, lastname ASC';

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $contacts = $stmt->fetchAll();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not load contacts.']);
    exit;
}

echo json_encode(['filter' => $filter, 'contacts' => $contacts]);
