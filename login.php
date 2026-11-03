<?php
require_once 'config.php';
require_once 'includes/mailer.php';

if (isLoggedIn()) {
    header("Location: explore.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if (($user['status'] ?? 'Active') === 'Suspended') {
            $error = "Your account has been suspended.";
        } else {
            // Generate OTP for login verification
            $otp = sprintf("%06d", mt_rand(100000, 999999));
            $otp_hash = password_hash($otp, PASSWORD_DEFAULT);
            $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            $update = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?");
            $update->execute([$otp_hash, $expires, $user['id']]);
            
            sendOTP($user['email'], $otp);
            
            // Security: Set pending session ONLY. Do NOT create login session yet.
            unset($_SESSION['user_id']);
            $_SESSION['pending_user_id'] = $user['id'];
            $_SESSION['otp_purpose'] = 'login';
            
            header("Location: verify_otp.php");
            exit;
        }
    } else {
        $error = "Invalid email or password";
    }
}
include 'includes/header.php';
?>

<div class="card" style="max-width: 400px; margin: 40px auto; padding: var(--space-8);">
    <h1 class="mb-2 text-center">Welcome back</h1>
    <p class="text-center text-muted mb-6">Log in to your SkillSync account.</p>
    
    <?php if ($error) echo "<div class='alert alert-error mb-4'>$error</div>"; ?>
    
    <form method="POST">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group mb-6">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn w-full" style="padding: var(--space-4); font-size: 1.1rem;">Login</button>
    </form>
    <p class="text-center mt-6 pt-6 border-t" style="border-top: 1px solid var(--border);">
        Need an account? <a href="register.php" style="color: var(--primary); font-weight: 600;">Register here</a>
    </p>
</div>

<?php include 'includes/footer.php'; ?>