<?php
session_start();

if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/config/db.php";

$isAdmin = (($_SESSION["role"] ?? "") === "Admin");
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit("Invalid contact ID.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function detailEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

// Retrieve a contact together with its creator and assigned user.
function getContact($pdo, $id)
{
    $stmt = $pdo->prepare(
        "SELECT contacts.*,
            CONCAT(creator.firstname, ' ', creator.lastname) AS creator_name,
            CONCAT(assigned.firstname, ' ', assigned.lastname) AS assigned_name
         FROM contacts
         LEFT JOIN users AS creator ON contacts.created_by = creator.id
         LEFT JOIN users AS assigned ON contacts.assigned_to = assigned.id
         WHERE contacts.id = ?"
    );

    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Verify existence before making any changes.
$contact = getContact($pdo, $id);

if (!$contact) {
    http_response_code(404);
    exit("Contact not found.");
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";

    if (!is_string($token) || !hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        $message = "Invalid request. Please reload the page and try again.";
        $messageType = "error";

    } else {
        try {
            if ($action === "assign") {
                $stmt = $pdo->prepare(
                    "UPDATE contacts
                     SET assigned_to = ?, updated_at = NOW()
                     WHERE id = ?"
                );

                $stmt->execute([$_SESSION["user_id"], $id]);
                $message = "Contact assigned to you successfully.";
                $messageType = "success";

            } elseif ($action === "switch") {
                $stmt = $pdo->prepare(
                    "UPDATE contacts
                     SET type = CASE
                         WHEN type = 'Sales Lead' THEN 'Support'
                         ELSE 'Sales Lead'
                     END,
                     updated_at = NOW()
                     WHERE id = ?"
                );

                $stmt->execute([$id]);
                $message = "Contact type updated successfully.";
                $messageType = "success";

            } else {
                http_response_code(400);
                $message = "Invalid contact action.";
                $messageType = "error";
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = "Unable to update contact. Please try again.";
            $messageType = "error";
        }
    }

    // Return the latest details after an action.
    $contact = getContact($pdo, $id);

    if (!$contact) {
        http_response_code(404);
        exit("Contact not found.");
    }
}

$fullName = trim(
    $contact["title"] . " " .
    $contact["firstname"] . " " .
    $contact["lastname"]
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact Details | Dolphin CRM</title>
    <link rel="stylesheet" href="assets/css/contact_details.css">
    <link rel="stylesheet" href="assets/css/add_note.css">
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

        <main class="content" id="contact-details" data-contact-id="<?= $id ?>">
            <!-- Only this summary is replaced when assigning or switching a contact. -->
            <section id="contact-summary">
                <div class="contact-heading">
                    <div class="contact-identity">
                        <div class="contact-avatar" aria-hidden="true">
                            <span>&#128100;</span>
                        </div>

                        <div>
                            <h1><?= detailEscape($fullName) ?></h1>

                            <p class="contact-meta">
                                Created on <?= detailEscape($contact["created_at"]) ?>
                                by <?= detailEscape($contact["creator_name"] ?? "Unknown user") ?>
                            </p>

                            <p class="contact-meta">
                                Updated on
                                <time id="contact-updated-at"><?= detailEscape($contact["updated_at"]) ?></time>
                            </p>

                            <span class="contact-type <?= $contact["type"] === "Sales Lead" ? "sales-lead" : "support" ?>">
                                <?= detailEscape($contact["type"]) ?>
                            </span>
                        </div>
                    </div>

                    <form method="POST" action="contact_details.php?id=<?= $id ?>"
                          class="contact-actions" data-contact-details-action>
                        <input type="hidden" name="csrf_token"
                               value="<?= detailEscape($_SESSION["csrf_token"]) ?>">

                        <button type="submit" name="action" value="assign" class="assign-button">
                            Assign to Me
                        </button>

                        <button type="submit" name="action" value="switch" class="switch-button">
                            Switch to <?= $contact["type"] === "Sales Lead" ? "Support" : "Sales Lead" ?>
                        </button>
                    </form>
                </div>

                <p class="contact-feedback <?= detailEscape($messageType) ?>"
                   role="status" aria-live="polite"><?= detailEscape($message) ?></p>

                <div class="contact-information">
                    <div class="contact-field">
                        <span>Email</span>
                        <p><?= detailEscape($contact["email"]) ?></p>
                    </div>

                    <div class="contact-field">
                        <span>Telephone</span>
                        <p><?= detailEscape($contact["telephone"]) ?></p>
                    </div>

                    <div class="contact-field">
                        <span>Company</span>
                        <p><?= detailEscape($contact["company"]) ?></p>
                    </div>

                    <div class="contact-field">
                        <span>Assigned To</span>
                        <p><?= detailEscape($contact["assigned_name"] ?? "Unassigned") ?></p>
                    </div>
                </div>
            </section>

            <!-- The independent Add Note module loads here through AJAX. -->
            <div id="contact-notes" data-notes-url="add_note.php?id=<?= $id ?>">
                <p class="notes-loading" role="status">Loading notes...</p>
                <noscript>Please enable JavaScript to view and add notes.</noscript>
            </div>
        </main>
    </div>

    <script src="assets/js/contact_details.js"></script>
    <script src="assets/js/add_note.js"></script>
<script src="assets/js/ajax-nav.js"></script>
</body>

</html>
