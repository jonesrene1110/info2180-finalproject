<?php
session_start();

if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// This project keeps its shared PDO connection in config/db.php.
require_once __DIR__ . "/config/db.php";

$isAdmin = (($_SESSION["role"] ?? "") === "Admin");
$message = "";
$messageType = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function contactEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

function contactPost($name)
{
    return isset($_POST[$name]) && is_string($_POST[$name])
        ? trim($_POST[$name])
        : "";
}

$titles = ["Mr.", "Mrs.", "Ms.", "Dr.", "Prof."];
$types = ["Sales Lead", "Support"];

// Retrieve users for the Assigned To dropdown.
$stmt = $pdo->query(
    "SELECT id, firstname, lastname FROM users ORDER BY firstname, lastname"
);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
$validUserIds = array_map("intval", array_column($users, "id"));

$values = [
    "title" => "Mr.",
    "firstname" => "",
    "lastname" => "",
    "email" => "",
    "telephone" => "",
    "company" => "",
    "type" => "Sales Lead",
    "assigned_to" => $validUserIds[0] ?? ""
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach (array_keys($values) as $field) {
        $values[$field] = contactPost($field);
    }

    $assignedTo = filter_var($values["assigned_to"], FILTER_VALIDATE_INT);
    $token = $_POST["csrf_token"] ?? "";
    $messageType = "error";

    if (!is_string($token) || !hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        $message = "Invalid request. Please reload the page and try again.";

    } elseif (!in_array($values["title"], $titles, true)) {
        $message = "Invalid title.";

    } elseif (
        $values["firstname"] === "" || $values["lastname"] === "" ||
        $values["telephone"] === "" || $values["company"] === ""
    ) {
        $message = "Please complete all fields.";

    } elseif (
        strlen($values["firstname"]) > 30 || strlen($values["lastname"]) > 30 ||
        strlen($values["email"]) > 255 || strlen($values["telephone"]) > 30 ||
        strlen($values["company"]) > 100
    ) {
        $message = "One or more fields exceed the allowed length.";

    } elseif (!filter_var($values["email"], FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email address.";

    } elseif (
        !preg_match('/^[0-9+() -]+$/', $values["telephone"]) ||
        !preg_match('/[0-9]/', $values["telephone"])
    ) {
        $message = "Invalid telephone number.";

    } elseif (!in_array($values["type"], $types, true)) {
        $message = "Invalid contact type.";

    } elseif (!in_array($assignedTo, $validUserIds, true)) {
        $message = "Invalid assigned user.";

    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO contacts
                (title, firstname, lastname, email, telephone, company,
                 type, assigned_to, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
            );

            $stmt->execute([
                $values["title"],
                $values["firstname"],
                $values["lastname"],
                $values["email"],
                $values["telephone"],
                $values["company"],
                $values["type"],
                $assignedTo,
                $_SESSION["user_id"]
            ]);

            $message = "Contact created successfully!";
            $messageType = "success";

            // Clear the form after a successful creation.
            $values = [
                "title" => "Mr.",
                "firstname" => "",
                "lastname" => "",
                "email" => "",
                "telephone" => "",
                "company" => "",
                "type" => "Sales Lead",
                "assigned_to" => $validUserIds[0] ?? ""
            ];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = "Unable to create the contact. Please try again.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Contact | Dolphin CRM</title>
    <link rel="stylesheet" href="assets/css/add_contact.css">
</head>

<body class="add-contact-body">
    <header class="topbar">
        <span class="logo" aria-hidden="true">&#128044;</span> Dolphin CRM
    </header>

    <div class="layout">
        <nav class="sidebar" aria-label="Main">
            <ul>
                <li><a href="dashboard.php">Home</a></li>
                <li><a href="add_contact.php" class="active" aria-current="page">New Contact</a></li>
                <?php if ($isAdmin): ?>
                    <li><a href="users.php">Users</a></li>
                <?php endif; ?>
            </ul>
            <hr>
            <a href="logout.php">Logout</a>
        </nav>

        <main class="content" id="content">
            <div class="add-contact-page">
                <h1>New Contact</h1>

                <form method="POST" action="add_contact.php" class="add-contact-form">
                    <input type="hidden" name="csrf_token" value="<?= contactEscape($_SESSION["csrf_token"]) ?>">

                    <label for="title">Title</label>
                    <select id="title" name="title" required>
                        <?php foreach ($titles as $title): ?>
                            <option value="<?= contactEscape($title) ?>" <?= $values["title"] === $title ? "selected" : "" ?>>
                                <?= contactEscape($title) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="firstname">First Name</label>
                    <input type="text" id="firstname" name="firstname" maxlength="30"
                        value="<?= contactEscape($values["firstname"]) ?>" required>

                    <label for="lastname">Last Name</label>
                    <input type="text" id="lastname" name="lastname" maxlength="30"
                        value="<?= contactEscape($values["lastname"]) ?>" required>

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" maxlength="255"
                        value="<?= contactEscape($values["email"]) ?>" required>

                    <label for="telephone">Telephone</label>
                    <input type="tel" id="telephone" name="telephone" maxlength="30"
                        value="<?= contactEscape($values["telephone"]) ?>" required>

                    <label for="company">Company</label>
                    <input type="text" id="company" name="company" maxlength="100"
                        value="<?= contactEscape($values["company"]) ?>" required>

                    <label for="type">Type</label>
                    <select id="type" name="type" required>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= contactEscape($type) ?>" <?= $values["type"] === $type ? "selected" : "" ?>>
                                <?= contactEscape($type) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="assigned_to">Assigned To</label>
                    <select id="assigned_to" name="assigned_to" required>
                        <?php if (empty($users)): ?>
                            <option value="">No users available</option>
                        <?php endif; ?>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= (int) $user["id"] ?>" <?= (string) $values["assigned_to"] === (string) $user["id"] ? "selected" : "" ?>>
                                <?= contactEscape($user["firstname"] . " " . $user["lastname"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">Save</button>
                </form>

                <p class="add-contact-message <?= contactEscape($messageType) ?>" role="status" aria-live="polite">

                    <?= contactEscape($message) ?>
                </p>
            </div>
        </main>
    </div>

    <script src="assets/js/add_contact.js"></script>
</body>

</html>