<?php
require_once __DIR__ . '/../config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$phpmailerDir = null;
if (file_exists(__DIR__ . '/PHPMailer/PHPMailer.php')) {
    $phpmailerDir = __DIR__ . '/PHPMailer';
} elseif (file_exists(__DIR__ . '/phpmailer/PHPMailer.php')) {
    $phpmailerDir = __DIR__ . '/phpmailer';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

if ($phpmailerDir) {
    require_once $phpmailerDir . '/Exception.php';
    require_once $phpmailerDir . '/PHPMailer.php';
    require_once $phpmailerDir . '/SMTP.php';
}

function sendOTP($email, $otp) {
    global $pdo;
    
    $subject = "Your SkillSync Verification Code";
    
    // HTML email template
    $message = "
    <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px; border: 1px solid #eaeaea; border-radius: 8px;'>
        <h2 style='color: #4F46E5; text-align: center;'>Welcome to SkillSync!</h2>
        <p style='font-size: 16px; color: #333;'>Hello,</p>
        <p style='font-size: 16px; color: #333;'>Your email verification code is:</p>
        <div style='text-align: center; margin: 30px 0;'>
            <span style='background-color: #F3F4F6; padding: 15px 30px; font-size: 24px; font-weight: bold; letter-spacing: 5px; border-radius: 5px; color: #111;'>$otp</span>
        </div>
        <p style='font-size: 14px; color: #666; text-align: center;'>This code will expire in 15 minutes.</p>
        <hr style='border: none; border-top: 1px solid #eaeaea; margin: 20px 0;'>
        <p style='font-size: 12px; color: #999; text-align: center;'>If you did not request this code, you can safely ignore this email.</p>
    </div>
    ";

    $mail = null;
    try {
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            throw new \Exception("PHPMailer library not found on server.");
        }
        $mail = new PHPMailer(true);
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER; 
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->Timeout    = 5; // Prevent hanging indefinitely if hosting blocks outbound port 587

        // Recipients
        $mail->setFrom(SMTP_USER, 'SkillSync');
        $mail->addAddress($email);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = "Your SkillSync Verification Code is: $otp. It will expire in 15 minutes.";

        $mail->send();
        
        $status = 'Sent';
        $error = null;
        unset($_SESSION['smtp_error_notice']);
    } catch (\Throwable $e) {
        $status = 'Failed';
        $error = ($mail && !empty($mail->ErrorInfo)) ? $mail->ErrorInfo : $e->getMessage();
        // On free hosting (like InfinityFree) where outbound SMTP is blocked by firewall:
        // Set OTP in session notice so the user can verify without being locked out.
        $_SESSION['smtp_error_notice'] = "Free Hosting Note: Outbound SMTP connection blocked (" . htmlspecialchars($error) . "). Your verification code is: <strong style='font-size: 1.15rem; color: #1e40af;'>$otp</strong>";
    }

    // Log the result to database safely without crashing if table is missing
    try {
        $stmt = $pdo->prepare('INSERT INTO email_logs (recipient, subject, status, error_message) VALUES (?, ?, ?, ?)');
        $stmt->execute([$email, $subject, $status, $error]);
    } catch (\Throwable $e) {
        // Suppress logging error on hosting if email_logs table is not yet migrated
    }
    
    return $status === 'Sent';
}
?>