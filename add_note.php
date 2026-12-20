<?php
session_start();

if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/config/db.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit("Invalid contact ID.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function noteEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

// Get the selected contact.
$stmt = $pdo->prepare(
    "SELECT id, firstname, updated_at FROM contacts WHERE id = ?"
);
$stmt->execute([$id]);
$contact = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contact) {
    http_response_code(404);
    exit("Contact not found.");
}

$message = "";
$messageType = "";
$comment = "";

// The only POST action supported by this separate endpoint is add_note.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";
    $submittedComment = $_POST["comment"] ?? "";
    $comment = is_string($submittedComment) ? trim($submittedComment) : "";

    if (!is_string($token) || !hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        $message = "Invalid request. Please reload the page and try again.";
        $messageType = "error";

    } elseif ($action !== "add_note") {
        http_response_code(400);
        $message = "Invalid note action.";
        $messageType = "error";

    } elseif ($comment === "") {
        $message = "Please enter a note.";
        $messageType = "error";

    } elseif (strlen($comment) > 65535) {
        $message = "This note is too long.";
        $messageType = "error";

    } else {
        try {
            $pdo->beginTransaction();

            // Lock the contact row so it cannot disappear during insertion.
            $stmt = $pdo->prepare("SELECT id FROM contacts WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            if (!$stmt->fetchColumn()) {
                throw new RuntimeException("Contact not found.");
            }

            $stmt = $pdo->prepare(
                "INSERT INTO notes (contact_id, comment, created_by, created_at)
                 VALUES (?, ?, ?, NOW())"
            );

            $stmt->execute([$id, $comment, $_SESSION["user_id"]]);

            $stmt = $pdo->prepare(
                "UPDATE contacts SET updated_at = NOW() WHERE id = ?"
            );
            $stmt->execute([$id]);

            $pdo->commit();

            $message = "Note added successfully!";
            $messageType = "success";
            $comment = "";

        } catch (PDOException | RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            $message = "Unable to save note. Please try again.";
            $messageType = "error";
        }
    }

    // Return the current timestamp with the refreshed notes.
    $stmt = $pdo->prepare(
        "SELECT id, firstname, updated_at FROM contacts WHERE id = ?"
    );
    $stmt->execute([$id]);
    $contact = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$contact) {
        http_response_code(404);
        exit("Contact not found.");
    }
}

// Retrieve only notes for the requested contact, including author names.
$stmt = $pdo->prepare(
    "SELECT notes.*,
        CONCAT(users.firstname, ' ', users.lastname) AS author_name
     FROM notes
     LEFT JOIN users ON notes.created_by = users.id
     WHERE notes.contact_id = ?
     ORDER BY notes.created_at ASC, notes.id ASC"
);

$stmt->execute([$id]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- An HTML fragment, not a second full page. -->
<section class="notes" data-updated-at="<?= noteEscape($contact["updated_at"]) ?>">
    <h2>Notes</h2>

    <?php if (empty($notes)): ?>
        <p class="notes-empty">No notes have been added yet.</p>
    <?php endif; ?>

    <?php foreach ($notes as $note): ?>
        <article class="note">
            <h4><?= noteEscape($note["author_name"] ?? "Unknown user") ?></h4>
            <p><?= nl2br(noteEscape($note["comment"])) ?></p>
            <small><?= noteEscape($note["created_at"]) ?></small>
        </article>
    <?php endforeach; ?>

    <div class="note-composer">
        <h3>Add a note about <?= noteEscape($contact["firstname"]) ?></h3>

        <form method="POST" action="add_note.php?id=<?= $id ?>" class="add-note-form">
            <input type="hidden" name="csrf_token"
                   value="<?= noteEscape($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="action" value="add_note">

            <textarea name="comment" aria-label="Note comment" placeholder="Enter details here"
                      rows="5" required><?= noteEscape($comment) ?></textarea>

            <button type="submit">Add Note</button>
        </form>

        <p class="note-feedback <?= noteEscape($messageType) ?>"
           role="status" aria-live="polite"><?= noteEscape($message) ?></p>
    </div>
</section>
