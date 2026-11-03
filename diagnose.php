<?php
/**
 * SkillSync Hosting Environment Diagnostic Tool
 * Safe diagnostic script to find the exact reason for HTTP 500 on hosting.
 * Does NOT reveal passwords, DB secrets, or credentials.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

header('Content-Type: text/html; charset=utf-8');

$results = [];

// 1. PHP Version & Core Extensions
$phpVersion = PHP_VERSION;
$requiredExtensions = ['pdo', 'pdo_mysql', 'openssl', 'session', 'filter', 'json'];
$extStatus = [];
foreach ($requiredExtensions as $ext) {
    $extStatus[$ext] = extension_loaded($ext);
}

// 2. Load Config & Test DB
$dbConnected = false;
$dbError = null;
$tableChecks = [];
$columnChecks = [];

if (file_exists(__DIR__ . '/config.php')) {
    try {
        require_once __DIR__ . '/config.php';
        $dbConnected = isset($pdo) && ($pdo instanceof PDO);
    } catch (\Throwable $e) {
        $dbError = $e->getMessage();
    }
} else {
    $dbError = "config.php file not found!";
}

if ($dbConnected) {
    $expectedTables = [
        'users',
        'skills',
        'requirements',
        'requirement_offers',
        'exchanges',
        'messages',
        'sessions',
        'feedback',
        'notifications',
        'announcements',
        'announcement_views',
        'reports',
        'audit_logs',
        'email_logs'
    ];

    foreach ($expectedTables as $table) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            $exists = $stmt->fetchColumn() !== false;
            $tableChecks[$table] = $exists ? 'OK' : 'MISSING';
        } catch (\Throwable $e) {
            $tableChecks[$table] = 'ERROR: ' . $e->getMessage();
        }
    }

    // Check specific columns needed for Login & Dashboard
    $neededColumns = [
        'users' => ['id', 'email', 'password', 'role', 'is_verified', 'otp_code', 'otp_expires_at', 'status', 'profile_image', 'timezone'],
        'notifications' => ['id', 'user_id', 'message', 'link', 'is_read', 'type'],
        'announcements' => ['id', 'title', 'description', 'cta_text', 'cta_link', 'is_active', 'created_by']
    ];

    foreach ($neededColumns as $tbl => $cols) {
        if (($tableChecks[$tbl] ?? '') === 'OK') {
            try {
                $q = $pdo->query("DESCRIBE `$tbl`");
                $existingCols = $q->fetchAll(PDO::FETCH_COLUMN, 0);
                foreach ($cols as $c) {
                    $columnChecks["$tbl.$c"] = in_array($c, $existingCols) ? 'OK' : 'MISSING';
                }
            } catch (\Throwable $e) {
                $columnChecks["$tbl.*"] = 'ERROR: ' . $e->getMessage();
            }
        } else {
            foreach ($cols as $c) {
                $columnChecks["$tbl.$c"] = 'TABLE MISSING';
            }
        }
    }
}

// 3. SMTP Connectivity Test (Check if Outbound Port 587 is Blocked)
$smtpCheck = 'Not Tested';
$smtpError = null;
if (defined('SMTP_HOST') && defined('SMTP_PORT')) {
    $host = SMTP_HOST;
    $port = (int)SMTP_PORT;
    $errno = 0;
    $errstr = '';
    // Set 5-second socket connection timeout to prevent hanging
    $socket = @fsockopen($host, $port, $errno, $errstr, 5);
    if ($socket) {
        $smtpCheck = "OPEN (Successfully connected to $host:$port)";
        fclose($socket);
    } else {
        $smtpCheck = "BLOCKED / FAILED (Could not connect to $host:$port within 5s. Error: $errstr [$errno])";
    }
}

// 4. Session Writable Check
$sessionWritable = false;
$sessionSavePath = session_save_path() ?: sys_get_temp_dir();
if (is_dir($sessionSavePath) && is_writable($sessionSavePath)) {
    $sessionWritable = true;
}

// 5. File & Directory Permission Checks
$pathsToCheck = [
    'uploads' => __DIR__ . '/uploads',
    'uploads/avatars' => __DIR__ . '/uploads/avatars'
];
$pathStatus = [];
foreach ($pathsToCheck as $name => $path) {
    $pathStatus[$name] = [
        'exists' => file_exists($path),
        'writable' => is_writable($path)
    ];
}

// 6. Case Sensitivity Check (Linux check)
$requiredFiles = [
    'config.php',
    'login.php',
    'register.php',
    'verify_otp.php',
    'explore.php',
    'includes/header.php',
    'includes/footer.php',
    'includes/mailer.php',
    'includes/timezone.php',
    'includes/PHPMailer/PHPMailer.php',
    'includes/PHPMailer/SMTP.php',
    'includes/PHPMailer/Exception.php',
];
$caseSensitivityStatus = [];
foreach ($requiredFiles as $rf) {
    $full = __DIR__ . '/' . $rf;
    $caseSensitivityStatus[$rf] = file_exists($full);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>SkillSync - Hosting Diagnostics</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; padding: 24px; background: #f8fafc; color: #1e293b; }
        .card { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); padding: 20px; margin-bottom: 20px; max-width: 800px; margin-left: auto; margin-right: auto; }
        h1 { margin-top: 0; color: #3b82f6; font-size: 1.5rem; }
        h2 { font-size: 1.1rem; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 0.9rem; }
        th, td { padding: 8px 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f1f5f9; }
        .ok { color: #16a34a; font-weight: bold; }
        .bad { color: #dc2626; font-weight: bold; }
        .warn { color: #d97706; font-weight: bold; }
        pre { background: #f1f5f9; padding: 12px; border-radius: 6px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="card">
        <h1>SkillSync Hosting Environment Diagnostics</h1>
        <p>This script checks the exact environmental differences between Localhost and your Hosting server.</p>

        <h2>1. PHP Environment</h2>
        <table>
            <tr><th>Setting</th><th>Value</th><th>Status</th></tr>
            <tr><td>PHP Version</td><td><?= htmlspecialchars($phpVersion) ?></td><td><?= version_compare($phpVersion, '7.4.0', '>=') ? '<span class="ok">OK</span>' : '<span class="bad">TOO OLD</span>' ?></td></tr>
            <tr><td>display_errors</td><td><?= ini_get('display_errors') ? 'On' : 'Off' ?></td><td><span class="warn">Debug Mode</span></td></tr>
            <tr><td>session.save_path</td><td><?= htmlspecialchars($sessionSavePath) ?></td><td><?= $sessionWritable ? '<span class="ok">Writable</span>' : '<span class="bad">Not Writable</span>' ?></td></tr>
            <?php foreach ($extStatus as $ext => $loaded): ?>
                <tr><td>Extension: <?= $ext ?></td><td><?= $loaded ? 'Enabled' : 'Disabled' ?></td><td><?= $loaded ? '<span class="ok">OK</span>' : '<span class="bad">MISSING</span>' ?></td></tr>
            <?php endforeach; ?>
        </table>

        <h2>2. Database Connection & Schema Check</h2>
        <?php if (!$dbConnected): ?>
            <p class="bad">Database Connection Failed: <?= htmlspecialchars($dbError ?: 'Unknown error') ?></p>
        <?php else: ?>
            <p class="ok">Database Connected Successfully.</p>
            <table>
                <tr><th>Table Name</th><th>Status on Hosting</th></tr>
                <?php foreach ($tableChecks as $t => $st): ?>
                    <tr>
                        <td><?= htmlspecialchars($t) ?></td>
                        <td><?= $st === 'OK' ? '<span class="ok">EXISTS</span>' : '<span class="bad">' . htmlspecialchars($st) . '</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <h3 style="margin-top: 16px; font-size: 1rem;">Required Columns for Login & Dashboard</h3>
            <table>
                <tr><th>Column</th><th>Status on Hosting</th></tr>
                <?php foreach ($columnChecks as $col => $st): ?>
                    <tr>
                        <td><?= htmlspecialchars($col) ?></td>
                        <td><?= $st === 'OK' ? '<span class="ok">EXISTS</span>' : '<span class="bad">' . htmlspecialchars($st) . '</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <h2>3. SMTP Outbound Port Reachability (Google SMTP Port 587)</h2>
        <table>
            <tr><th>Target</th><th>Result</th></tr>
            <tr>
                <td>smtp.gmail.com:587</td>
                <td><?= strpos($smtpCheck, 'OPEN') === 0 ? '<span class="ok">' . htmlspecialchars($smtpCheck) . '</span>' : '<span class="bad">' . htmlspecialchars($smtpCheck) . '</span>' ?></td>
            </tr>
        </table>
        <?php if (strpos($smtpCheck, 'BLOCKED') !== false): ?>
            <div style="background: #fef2f2; border-left: 4px solid #dc2626; padding: 12px; margin-top: 10px; border-radius: 4px;">
                <strong class="bad">CRITICAL HOSTING DIFFERENCE DETECTED:</strong><br>
                Your hosting server's firewall is blocking outbound TCP port 587. When a user submits Login, <code>sendOTP()</code> calls PHPMailer which hangs for 30 seconds waiting for a response until PHP hits <code>max_execution_time</code> and dies with HTTP 500!
            </div>
        <?php endif; ?>

        <h2>4. Directory Permissions</h2>
        <table>
            <tr><th>Directory</th><th>Exists</th><th>Writable</th></tr>
            <?php foreach ($pathStatus as $dir => $st): ?>
                <tr>
                    <td><?= htmlspecialchars($dir) ?></td>
                    <td><?= $st['exists'] ? '<span class="ok">YES</span>' : '<span class="bad">NO</span>' ?></td>
                    <td><?= $st['writable'] ? '<span class="ok">YES</span>' : '<span class="bad">NO</span>' ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <h2>5. Linux Case Sensitivity Check</h2>
        <table>
            <tr><th>File Path</th><th>Found on Server</th></tr>
            <?php foreach ($caseSensitivityStatus as $f => $exists): ?>
                <tr>
                    <td><?= htmlspecialchars($f) ?></td>
                    <td><?= $exists ? '<span class="ok">EXISTS</span>' : '<span class="bad">NOT FOUND (Case sensitive mismatch)</span>' ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>

