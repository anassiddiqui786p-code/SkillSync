<?php
// Disable public error display for production security
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');

session_start();

$host = 'localhost';
$db   = 'skillsync_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

// SMTP Email Configuration for Gmail
define('SMTP_HOST', '');
define('SMTP_USER', '');      // <-- PUT YOUR GMAIL ADDRESS HERE
define('SMTP_PASS', '');         // <-- PUT YOUR 16-DIGIT GMAIL APP PASSWORD HERE
define('SMTP_PORT', );

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $pdo->exec("SET time_zone = '+00:00'");
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

/**
 * Auto-sync database schema on hosting (e.g. InfinityFree)
 * Ensures all required tables and columns exist without manual migration headaches.
 */
function ensureDatabaseSchema($pdo) {
    static $synced = false;
    if ($synced) return;
    $synced = true;

    try {
        // 1. Sync users table columns
        $uCols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN, 0);
        
        if (!in_array('status', $uCols)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('Active', 'Suspended') DEFAULT 'Active'");
        }
        if (!in_array('otp_code', $uCols)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN otp_code VARCHAR(255) NULL");
        }
        if (!in_array('otp_expires_at', $uCols)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN otp_expires_at TIMESTAMP NULL");
        }
        if (!in_array('role', $uCols)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('user', 'moderator', 'support_admin', 'analytics_admin', 'super_admin') DEFAULT 'user'");
        }
        if (!in_array('is_verified', $uCols)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN is_verified TINYINT(1) DEFAULT 0");
        }
        if (!in_array('profile_image', $uCols)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) NULL");
        }
        if (!in_array('timezone', $uCols)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN timezone VARCHAR(64) NULL");
        }
        if (!in_array('last_active_at', $uCols)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN last_active_at TIMESTAMP NULL");
        }

        // 2. Announcements table
        $pdo->exec("CREATE TABLE IF NOT EXISTS announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            cta_text VARCHAR(100),
            cta_link VARCHAR(255),
            start_date DATE,
            end_date DATE,
            is_active BOOLEAN DEFAULT TRUE,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // 3. Announcement views table
        $pdo->exec("CREATE TABLE IF NOT EXISTS announcement_views (
            user_id INT NOT NULL,
            announcement_id INT NOT NULL,
            viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, announcement_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // 4. Email logs table
        $pdo->exec("CREATE TABLE IF NOT EXISTS email_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            recipient VARCHAR(255) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            status ENUM('Sent', 'Failed') DEFAULT 'Sent',
            error_message TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // 5. Notifications table type column
        $nCols = $pdo->query("SHOW COLUMNS FROM notifications")->fetchAll(PDO::FETCH_COLUMN, 0);
        if (!in_array('type', $nCols)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN type ENUM('exchange_request', 'exchange_accepted', 'exchange_rejected', 'session_proposed', 'session_confirmed', 'announcement', 'system') DEFAULT 'system'");
        }

        // 6. Sessions table timezone columns
        $sCols = $pdo->query("SHOW COLUMNS FROM sessions")->fetchAll(PDO::FETCH_COLUMN, 0);
        if (!in_array('canonical_start_utc', $sCols)) {
            $pdo->exec("ALTER TABLE sessions ADD COLUMN canonical_start_utc DATETIME NULL");
        }
        if (!in_array('creator_timezone', $sCols)) {
            $pdo->exec("ALTER TABLE sessions ADD COLUMN creator_timezone VARCHAR(64) NULL");
        }

        // 7. Audit logs table
        $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT NOT NULL,
            action VARCHAR(255) NOT NULL,
            target_type VARCHAR(100),
            target_id INT,
            reason TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // 8. Reports table
        $pdo->exec("CREATE TABLE IF NOT EXISTS reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            reported_by INT NOT NULL,
            reported_user_id INT NULL,
            target_type ENUM('user', 'skill', 'exchange', 'conversation', 'session') NOT NULL,
            target_id INT NOT NULL,
            reason TEXT NOT NULL,
            status ENUM('Pending', 'Under Review', 'Resolved', 'Dismissed') DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (\Throwable $e) {
        // Suppress if DB user has restricted DDL rights
    }
}
ensureDatabaseSchema($pdo);

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUser() {
    global $pdo;
    $id = getCurrentUserId();
    if (!$id) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
    $user = getCurrentUser();
    if ($user && $user['status'] === 'Suspended') {
        session_destroy();
        die("Your account has been suspended.");
    }
}

function requireVerified() {
    requireLogin();
    $user = getCurrentUser();
    if (!$user['is_verified']) {
        header("Location: verify_otp.php");
        exit;
    }
}

function isAdmin() {
    $user = getCurrentUser();
    return $user && in_array($user['role'], ['super_admin', 'moderator', 'support_admin', 'analytics_admin']);
}

function isSuperAdmin() {
    $user = getCurrentUser();
    return $user && $user['role'] === 'super_admin';
}

function requireAdmin() {
    if (!isAdmin()) {
        header("HTTP/1.1 403 Forbidden");
        die("403 Forbidden: Administrator access required.");
    }
}

function requireSuperAdmin() {
    if (!isSuperAdmin()) {
        header("HTTP/1.1 403 Forbidden");
        die("403 Forbidden: Super Administrator access required.");
    }
}

function getUnreadNotificationCount() {
    global $pdo;
    $id = getCurrentUserId();
    if (!$id) return 0;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
    $stmt->execute([$id]);
    return $stmt->fetchColumn();
}

function addNotification($pdo, $userId, $message, $link = null, $type = 'system') {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, link, type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $message, $link, $type]);
}

function getCurrentUserName() {
    $u = getCurrentUser();
    return $u ? $u['name'] : 'User';
}

function getUserAvatarUrl($profile_image, $is_admin = false) {
    if (!$profile_image) return null;
    $prefix = $is_admin ? '../' : '';
    $clean_path = ltrim($profile_image, '/\\');
    $abs_path = __DIR__ . '/' . $clean_path;
    if (file_exists($abs_path)) {
        return $prefix . $clean_path;
    }
    return null;
}

function renderUserAvatar($profile_image, $name, $size = 40, $is_admin = false, $extra_style = '') {
    $url = getUserAvatarUrl($profile_image, $is_admin);
    $initial = strtoupper(substr(trim($name ?: 'U'), 0, 1));
    $fontSize = max(12, round($size * 0.42));
    
    if ($url) {
        $safe_url = htmlspecialchars($url);
        $safe_name = htmlspecialchars($name ?: 'User');
        return "<img src=\"{$safe_url}\" alt=\"{$safe_name}\" style=\"width: {$size}px; height: {$size}px; min-width: {$size}px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border); vertical-align: middle; flex-shrink: 0; {$extra_style}\">";
    }
    
    $colors = ['#4F46E5', '#2563EB', '#059669', '#D97706', '#DC2626', '#7C3AED', '#0891B2', '#DB2777'];
    $colorIndex = crc32($name ?: 'U') % count($colors);
    $bgColor = $colors[abs($colorIndex)];
    
    return "<div class=\"avatar-fallback\" style=\"width: {$size}px; height: {$size}px; min-width: {$size}px; border-radius: 50%; background: {$bgColor}; color: #ffffff; display: inline-flex; align-items: center; justify-content: center; font-weight: 600; font-size: {$fontSize}px; text-transform: uppercase; user-select: none; vertical-align: middle; flex-shrink: 0; {$extra_style}\">{$initial}</div>";
}

function handleAvatarUpload($file_array, &$error = null, $existing_image = null) {
    if (!isset($file_array) || !is_array($file_array) || $file_array['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    
    if ($file_array['error'] !== UPLOAD_ERR_OK) {
        $error = "Image upload failed (code: " . $file_array['error'] . ").";
        return false;
    }
    
    $maxSize = 3 * 1024 * 1024; // 3MB limit
    if ($file_array['size'] > $maxSize) {
        $error = "Image size must be less than 3MB.";
        return false;
    }
    
    $origName = $file_array['name'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExts)) {
        $error = "Only JPG, JPEG, PNG, and WEBP image formats are supported.";
        return false;
    }
    
    $tmpPath = $file_array['tmp_name'];
    if (!is_uploaded_file($tmpPath)) {
        $error = "Security validation failed: invalid file upload.";
        return false;
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $tmpPath);
    finfo_close($finfo);
    
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowedMimes)) {
        $error = "Invalid image file format ($mime).";
        return false;
    }
    
    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false) {
        $error = "Uploaded file is not a valid image.";
        return false;
    }
    
    $uploadDir = __DIR__ . '/uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $newFileName = 'avatar_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $targetPath = $uploadDir . $newFileName;
    
    if (!move_uploaded_file($tmpPath, $targetPath)) {
        $error = "Failed to save uploaded image to server.";
        return false;
    }
    
    if ($existing_image) {
        deleteAvatarFile($existing_image);
    }
    
    return 'uploads/avatars/' . $newFileName;
}

function deleteAvatarFile($filepath) {
    if (!$filepath) return;
    $clean_path = ltrim($filepath, '/\\');
    if (strpos($clean_path, 'uploads/avatars/') === 0) {
        $abs = __DIR__ . '/' . $clean_path;
        if (file_exists($abs) && is_file($abs)) {
            @unlink($abs);
        }
    }
}

require_once __DIR__ . '/includes/timezone.php';
?>