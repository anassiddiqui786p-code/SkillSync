<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkillSync Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
    (function() {
        try {
            var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
            if (tz) {
                var m = document.cookie.match(/(?:^|;\s*)user_tz=([^;]+)/);
                if (!m || decodeURIComponent(m[1]) !== tz) {
                    document.cookie = "user_tz=" + encodeURIComponent(tz) + "; path=/; max-age=31536000; SameSite=Lax";
                }
            }
        } catch(e) {}
    })();
    </script>
    <style>
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }
        .admin-sidebar {
            width: 250px;
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: var(--space-4);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        .admin-sidebar a {
            display: block;
            padding: var(--space-3) var(--space-4);
            color: var(--text-main);
            text-decoration: none;
            border-radius: var(--radius-sm);
            margin-bottom: var(--space-1);
        }
        .admin-sidebar a:hover {
            background: var(--bg);
        }
        .admin-sidebar a.active {
            background: var(--primary-light);
            color: var(--primary);
            font-weight: 500;
        }
        .admin-sidebar h3 {
            font-size: 0.8rem;
            text-transform: uppercase;
            color: var(--text-muted);
            margin: var(--space-6) 0 var(--space-2) var(--space-4);
            letter-spacing: 0.5px;
        }
        .admin-main {
            flex-grow: 1;
            padding: var(--space-8);
            background: var(--bg);
            overflow-y: auto;
        }
        @media (max-width: 768px) {
            .admin-layout {
                flex-direction: column;
            }
            .admin-sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid var(--border);
            }
            .admin-main {
                padding: var(--space-4);
            }
        }
    </style>
</head>
<body>
    <?php
    $current_page = basename($_SERVER['SCRIPT_NAME']);
    ?>
    <div class="admin-layout">
        <div class="admin-sidebar">
            <a href="../explore.php" style="font-weight: bold; font-size: 1.2rem; color: var(--primary); margin-bottom: var(--space-6);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-right: 4px;"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 12 12 17 22 12"></polyline><polyline points="2 17 12 22 22 17"></polyline></svg>
                SkillSync
            </a>
            
            <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">Dashboard</a>
            
            <h3>Management</h3>
            <a href="users.php" class="<?= $current_page == 'users.php' ? 'active' : '' ?>">Users</a>
            <a href="skills.php" class="<?= $current_page == 'skills.php' ? 'active' : '' ?>">Skills</a>
            <a href="exchanges.php" class="<?= $current_page == 'exchanges.php' ? 'active' : '' ?>">Exchanges</a>
            <a href="conversations.php" class="<?= $current_page == 'conversations.php' ? 'active' : '' ?>">Conversations</a>
            <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">Reports</a>
            <a href="announcements.php" class="<?= $current_page == 'announcements.php' ? 'active' : '' ?>">Announcements</a>
            
            <h3>System</h3>
            <a href="analytics.php" class="<?= $current_page == 'analytics.php' ? 'active' : '' ?>">Analytics</a>
            <a href="audit_logs.php" class="<?= $current_page == 'audit_logs.php' ? 'active' : '' ?>">Audit Logs</a>
            <a href="health.php" class="<?= $current_page == 'health.php' ? 'active' : '' ?>">System Health</a>
        </div>
        <div class="admin-main">
