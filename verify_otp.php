<?php
require_once 'config.php';
require_once 'includes/mailer.php';

// Allow user to cancel pending verification and return to login
if (isset($_GET['cancel'])) {
    unset($_SESSION['pending_user_id']);
    unset($_SESSION['otp_purpose']);
    unset($_SESSION['smtp_error_notice']);
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['pending_user_id'] ?? $_SESSION['user_id'] ?? null;

if (!$user_id) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    unset($_SESSION['pending_user_id']);
    unset($_SESSION['user_id']);
    header('Location: login.php');
    exit;
}

// If already fully logged in and verified, without a pending login OTP, proceed to explore
if (isset($_SESSION['user_id']) && !isset($_SESSION['pending_user_id']) && $user['is_verified']) {
    header('Location: explore.php');
    exit;
}

$error = '';
$success = '';
$is_login_otp = (isset($_SESSION['otp_purpose']) && $_SESSION['otp_purpose'] === 'login');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify'])) {
        // Collect OTP from inputs
        $otp = '';
        for ($i = 1; $i <= 6; $i++) {
            $otp .= $_POST['otp_'.$i] ?? '';
        }

        if (empty($user['otp_code'])) {
            $error = 'No verification code found. Please click "Resend OTP" below.';
        } elseif (strtotime($user['otp_expires_at']) < time()) {
            $error = 'Verification code has expired. Please request a new one.';
        } elseif (password_verify($otp, $user['otp_code'])) {
            // Correct OTP: Mark user verified and clear OTP
            $stmt = $pdo->prepare('UPDATE users SET is_verified = TRUE, otp_code = NULL, otp_expires_at = NULL WHERE id = ?');
            $stmt->execute([$user_id]);

            // SECURITY REQUIREMENT: Create the actual authenticated login session NOW
            $_SESSION['user_id'] = $user_id;
            unset($_SESSION['pending_user_id']);
            unset($_SESSION['otp_purpose']);
            unset($_SESSION['smtp_error_notice']);

            header('Location: explore.php');
            exit;
        } else {
            // Wrong OTP: DO NOT create login session!
            $error = 'Incorrect verification code. Please check your email and try again.';
        }
    } elseif (isset($_POST['resend'])) {
        // Resend logic: generate fresh code
        $otp = sprintf('%06d', mt_rand(100000, 999999));
        $otp_hash = password_hash($otp, PASSWORD_DEFAULT);
        $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        
        $stmt = $pdo->prepare('UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?');
        $stmt->execute([$otp_hash, $expires, $user_id]);
        
        // Refresh local record
        $user['otp_code'] = $otp_hash;
        $user['otp_expires_at'] = $expires;
        
        sendOTP($user['email'], $otp);
        $success = 'A fresh 6-digit verification code has been sent to your email.';
    }
}

include 'includes/header.php';
?>

<div class='card' style='max-width: 500px; margin: 40px auto; padding: var(--space-8); text-align: center;'>
    <h1 class='mb-2'><?= $is_login_otp ? 'Two-Step Login Verification' : 'Verify your email' ?></h1>
    <p class='text-muted mb-6'>
        <?= $is_login_otp 
            ? 'Enter the 6-digit security code sent to <strong>' . htmlspecialchars($user['email']) . '</strong> to log in.' 
            : 'We\'ve sent a verification code to <strong>' . htmlspecialchars($user['email']) . '</strong>.' ?>
    </p>
    
    <?php if ($error) echo '<div class="alert alert-error mb-4">'.$error.'</div>'; ?>
    <?php if ($success) echo '<div class="alert alert-success mb-4">'.$success.'</div>'; ?>
    <?php if (!empty($_SESSION['smtp_error_notice'])) echo '<div class="alert mb-4" style="background: #fffbeb; border: 1px solid #f59e0b; color: #92400e; padding: 12px; border-radius: var(--radius-md); font-size: 0.95rem; line-height: 1.5; text-align: left;">'.$_SESSION['smtp_error_notice'].'</div>'; ?>
    
    <form method='POST' id='otpForm'>
        <div class='flex gap-2 justify-center mb-6' style='justify-content: center;'>
            <?php for ($i = 1; $i <= 6; $i++): ?>
                <input type='text' name='otp_<?= $i ?>' class='form-control text-center' style='width: 50px; height: 60px; font-size: 1.5rem; border-radius: var(--radius-md); padding: 0;' maxlength='1' required autocomplete='off'>
            <?php endfor; ?>
        </div>
        <button type='submit' name='verify' class='btn w-full mb-4' style='padding: var(--space-4); font-size: 1.1rem;'>
            <?= $is_login_otp ? 'Verify & Log In' : 'Verify Email' ?>
        </button>
    </form>
    
    <form method='POST'>
        <p class='text-muted' style='font-size: 0.9rem; margin-bottom: var(--space-4);'>
            Didn't receive the code? 
            <button type='submit' name='resend' style='background:none; border:none; color: var(--primary); font-weight: 600; cursor: pointer; text-decoration: underline; padding: 0;'>Resend OTP</button>
        </p>
    </form>
    <div style="border-top: 1px solid var(--border); padding-top: var(--space-4); margin-top: var(--space-4);">
        <a href="verify_otp.php?cancel=1" style="color: var(--text-muted); font-size: 0.85rem; text-decoration: none;">← Cancel and use a different account</a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputs = document.querySelectorAll('input[name^="otp_"]');
    
    inputs.forEach((input, index) => {
        input.addEventListener('input', function(e) {
            // Auto advance
            if (this.value.length === 1 && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }
        });
        
        input.addEventListener('keydown', function(e) {
            // Backspace to previous
            if (e.key === 'Backspace' && this.value.length === 0 && index > 0) {
                inputs[index - 1].focus();
            }
        });
        
        // Handle paste
        input.addEventListener('paste', function(e) {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').substring(0, 6);
            if (pasted) {
                for (let i = 0; i < pasted.length; i++) {
                    if (inputs[i]) {
                        inputs[i].value = pasted[i];
                    }
                }
                if (pasted.length < 6) {
                    inputs[pasted.length].focus();
                } else {
                    inputs[5].focus();
                }
            }
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
