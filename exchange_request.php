<?php
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();
$receiver_id = $_GET['receiver_id'] ?? null;
$requirement_id = $_GET['requirement_id'] ?? null;

if (!$receiver_id || $receiver_id == $user_id) {
    die("Invalid request.");
}

// Fetch receiver info
$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$receiver_id]);
$receiver = $stmt->fetch();

$want_to_learn = "";
if ($requirement_id) {
    $stmt = $pdo->prepare("SELECT want_to_learn FROM requirements WHERE id = ? AND user_id = ?");
    $stmt->execute([$requirement_id, $receiver_id]);
    $req = $stmt->fetch();
    if ($req) {
        $want_to_learn = $req['want_to_learn'];
    }
}

// Fetch my skills
$stmt = $pdo->prepare("SELECT * FROM skills WHERE user_id = ?");
$stmt->execute([$user_id]);
$my_skills = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $offer_skill_id = $_POST['offer_skill_id'];
    $learn_skill_name = trim($_POST['learn_skill_name']);
    $message = trim($_POST['message']);

    $stmt = $pdo->prepare("INSERT INTO exchanges (sender_id, receiver_id, requirement_id, offer_skill_id, learn_skill_name, message) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $receiver_id, $requirement_id ?: null, $offer_skill_id, $learn_skill_name, $message])) {
        // Notification
        addNotification($pdo, $receiver_id, "You received a new exchange request from " . getCurrentUserName(), "my_exchanges.php");
        header("Location: my_exchanges.php");
        exit;
    } else {
        $error = "Failed to send request.";
    }
}

function getCurrentUserName() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchColumn() ?: 'Someone';
}

include 'includes/header.php';
?>

<div class="page-header text-center mb-8">
    <h1>Exchange Request</h1>
    <p>Propose a skill exchange with <?= htmlspecialchars($receiver['name']) ?>.</p>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <?php if (isset($error)) echo "<div class='alert alert-error'>$error</div>"; ?>
    <form method="POST">
        <h3 class="mb-4 pb-2 border-b" style="border-bottom: 1px solid var(--border);">1. What will you offer?</h3>
        <div class="form-group mb-6">
            <label class="mb-3">Select one of your skills to teach</label>
            <?php if (empty($my_skills)): ?>
                <div class="alert alert-warning" style="background: var(--warning-bg); color: var(--warning); border: 1px solid #FDE68A; padding: var(--space-4); border-radius: var(--radius-sm);">
                    <p style="margin: 0;">You have no skills to offer! <a href="my_skills.php" style="color: var(--warning); text-decoration: underline; font-weight: 600;">Add some here</a> first.</p>
                </div>
            <?php else: ?>
                <select name="offer_skill_id" class="form-control" required>
                    <?php foreach ($my_skills as $skill): ?>
                        <option value="<?= $skill['id'] ?>"><?= htmlspecialchars($skill['skill_name']) ?> (<?= $skill['level'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <h3 class="mb-4 pb-2 border-b" style="border-bottom: 1px solid var(--border);">2. What do you want to learn?</h3>
        <div class="form-group mb-6">
            <label>Target Skill from <?= htmlspecialchars($receiver['name']) ?></label>
            <input type="text" name="learn_skill_name" class="form-control" value="<?= htmlspecialchars($want_to_learn) ?>" placeholder="e.g. React, Spanish" required>
        </div>

        <h3 class="mb-4 pb-2 border-b" style="border-bottom: 1px solid var(--border);">3. Message</h3>
        <div class="form-group mb-6">
            <label>Introduce yourself and your goals</label>
            <textarea name="message" class="form-control" rows="4" placeholder="Hi! I'm really interested in learning..." required></textarea>
        </div>

        <button type="submit" class="btn w-full" style="font-size: 1.1rem; padding: var(--space-4);" <?= empty($my_skills) ? 'disabled' : '' ?>>
            Send Request
        </button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>