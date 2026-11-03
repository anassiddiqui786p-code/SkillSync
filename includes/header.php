<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkillSync</title>
    <link rel="stylesheet" href="assets/css/style.css">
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
</head>
<body>
    <?php
    $current_page = basename($_SERVER['SCRIPT_NAME']);
    $unread_count = 0;
    $unseen_announcements = 0;
    if (isLoggedIn()) {
        $unread_count = getUnreadNotificationCount();
        $unseen_announcements = getUnseenAnnouncementCount($pdo, getCurrentUserId());
        $is_admin = isAdmin();
    }
    ?>
    <nav>
        <a href="index.php" class="logo">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="feather feather-layers" style="color: var(--primary)"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 12 12 17 22 12"></polyline><polyline points="2 17 12 22 22 17"></polyline></svg>
            SkillSync
        </a>
        <div class="flex align-center gap-4">
            <?php if ($unread_count > 0): ?>
                <div class="mobile-notification-dot" style="width: 8px; height: 8px; background: var(--error); border-radius: 50%; display: none;"></div>
            <?php endif; ?>
            <button class="menu-toggle" onclick="document.querySelector('.nav-links').classList.toggle('active')">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="24" height="24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
        <div class="nav-links">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="explore.php" class="<?= $current_page == 'explore.php' ? 'active' : '' ?>">
                    Explore
                    <?php if ($unseen_announcements > 0): ?>
                        <span class="badge" style="background: #F59E0B; color: #ffffff; font-size: 0.65rem; padding: 1px 5px; border-radius: 999px; margin-left: 2px;" title="<?= $unseen_announcements ?> new announcement<?= $unseen_announcements > 1 ? 's' : '' ?>">📢 <?= $unseen_announcements ?></span>
                    <?php endif; ?>
                </a>
                <a href="requirements.php" class="<?= $current_page == 'requirements.php' || $current_page == 'create_requirement.php' ? 'active' : '' ?>">Board</a>
                <a href="my_skills.php" class="<?= $current_page == 'my_skills.php' ? 'active' : '' ?>">My Skills</a>
                <a href="my_exchanges.php" class="<?= $current_page == 'my_exchanges.php' ? 'active' : '' ?>">Exchanges</a>
                <a href="notifications.php" class="<?= $current_page == 'notifications.php' ? 'active' : '' ?>" style="display: flex; align-items: center; gap: 4px;">
                    Notifications 
                    <?php if ($unread_count > 0): ?>
                        <span class="badge badge-error" style="font-size: 0.75rem; padding: 2px 6px; border-radius: 10px; background: var(--error); color: white; border: none;"><?= $unread_count > 9 ? '9+' : $unread_count ?></span>
                    <?php endif; ?>
                </a>
                <?php $current_u = getCurrentUser(); ?>
                <a href="profile.php" class="<?= $current_page == 'profile.php' && (!isset($_GET['id']) || $_GET['id'] == $_SESSION['user_id']) ? 'active' : '' ?>" style="display: inline-flex; align-items: center; gap: 6px;">
                    <?= renderUserAvatar($current_u['profile_image'] ?? null, $current_u['name'] ?? 'U', 22) ?>
                    <span>Profile</span>
                </a>
                <?php if ($is_admin): ?>
                    <a href="admin/index.php" style="color: var(--primary); font-weight: 600;">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php" class="<?= $current_page == 'login.php' ? 'active' : '' ?>">Login</a>
                <a href="register.php" class="<?= $current_page == 'register.php' ? 'active' : '' ?>">Register</a>
            <?php endif; ?>
        </div>
    </nav>
    <div class="container">
