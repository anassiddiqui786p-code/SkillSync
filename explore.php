<?php
require_once 'config.php';
requireLogin();

$search = $_GET['search'] ?? '';

$query = "
    SELECT s.id as skill_id, s.skill_name, s.level, s.description, u.id as user_id, u.name, u.profile_image 
    FROM skills s
    JOIN users u ON s.user_id = u.id
    WHERE u.id != ?
";
$params = [getCurrentUserId()];

if ($search) {
    $query .= " AND s.skill_name LIKE ?";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$results = $stmt->fetchAll();

$current_user_id = getCurrentUserId();

// Fetch Active Announcements
$active_announcements = [];
try {
    $stmt_ann = $pdo->query("SELECT * FROM announcements WHERE is_active = 1 ORDER BY created_at DESC");
    $active_announcements = $stmt_ann->fetchAll();

    // Mark active announcements as seen by current user
    foreach ($active_announcements as $ann_item) {
        markAnnouncementSeen($pdo, $current_user_id, $ann_item['id']);
    }
} catch (\Throwable $e) {
    // If announcements table is not yet migrated on hosting, avoid HTTP 500
    $active_announcements = [];
}

$target_announcement_id = (int)($_GET['announcement_id'] ?? 0);

include 'includes/header.php';
?>

<div class="page-header text-center">
    <h1>Explore Skills</h1>
    <p>Find people and skills that match what you want to learn.</p>
</div>

<?php if (!empty($active_announcements)): ?>
    <div class="announcements-wrapper" style="max-width: 800px; margin: 0 auto var(--space-8);">
        <?php foreach ($active_announcements as $ann): ?>
            <?php 
            $is_targeted = ($target_announcement_id > 0 && $ann['id'] == $target_announcement_id);
            $cta_link = trim($ann['cta_link'] ?? '');
            $cta_text = trim($ann['cta_text'] ?? '');
            if (!empty($cta_link) && empty($cta_text)) {
                $cta_text = "Learn More";
            }
            ?>
            <div id="announcement-<?= $ann['id'] ?>" class="card announcement-card" style="margin-bottom: var(--space-4); border-left: 4px solid var(--primary); background: #ffffff; padding: var(--space-6); <?= $is_targeted ? 'box-shadow: 0 0 0 2px var(--primary);' : '' ?>">
                <div class="space-between align-center mb-2 flex-wrap" style="gap: 8px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 1.25rem;">📢</span>
                        <span class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 600; font-size: 0.75rem;">
                            Announcement
                        </span>
                    </div>
                    <?php if (!empty($ann['created_at'])): ?>
                        <span class="text-muted text-sm" style="font-size: 0.8rem;">
                            <?= htmlspecialchars(formatUserDateTime($ann['created_at'])) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--text-main); margin-bottom: var(--space-2); word-break: break-word;">
                    <?= htmlspecialchars($ann['title']) ?>
                </h3>

                <?php if (!empty($ann['description'])): ?>
                    <p style="color: var(--text-secondary); font-size: 0.95rem; line-height: 1.55; margin-bottom: <?= (!empty($cta_link) && !empty($cta_text)) ? 'var(--space-4)' : '0' ?>; white-space: pre-line; word-break: break-word;">
                        <?= htmlspecialchars($ann['description']) ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($cta_link) && !empty($cta_text)): ?>
                    <div style="margin-top: var(--space-3);">
                        <a href="<?= htmlspecialchars($cta_link) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; font-size: 0.875rem;">
                            <?= htmlspecialchars($cta_text) ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card no-hover" style="max-width: 700px; margin: 0 auto var(--space-8);">
    <form method="GET" class="search-box">
        <input type="text" name="search" class="form-control" placeholder="Search skills (e.g. JavaScript, Design, Python)..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        <button type="submit" class="btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            Search
        </button>
    </form>
</div>

<div style="max-width: 800px; margin: 0 auto;">
    <div class="space-between mb-4">
        <h3><?= $search ? 'Search Results' : 'Recently Added Skills' ?></h3>
        <span class="text-muted text-sm"><?= count($results) ?> found</span>
    </div>

    <?php if (empty($results)): ?>
        <div class="empty-state">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" /></svg>
            <h3>No skills found</h3>
            <p>We couldn't find a skill matching your search.<br>Try another keyword or browse the board.</p>
            <a href="explore.php" class="btn btn-outline mt-4">Clear Search</a>
        </div>
    <?php else: ?>
        <div class="flex-col gap-4">
            <?php foreach ($results as $row): ?>
                <div class="card" style="margin-bottom: 0;">
                    <div class="space-between" style="align-items: flex-start;">
                        <div class="flex gap-4 w-full">
                            <div style="flex-shrink: 0;">
                                <?= renderUserAvatar($row['profile_image'], $row['name'], 48) ?>
                            </div>
                            <div style="flex-grow: 1;">
                                <div class="space-between flex-wrap mb-2">
                                    <h4 style="margin:0; font-size: 1.1rem;"><?= htmlspecialchars($row['name']) ?></h4>
                                    <span class="skill-tag" style="margin:0; background: var(--primary-light); color: var(--primary); border:none;">
                                        <?= htmlspecialchars($row['skill_name']) ?> &bull; <?= $row['level'] ?>
                                    </span>
                                </div>
                                <p class="mb-4">"<?= htmlspecialchars($row['description']) ?>"</p>
                                <div class="flex stack-mobile">
                                    <a href="exchange_request.php?receiver_id=<?= $row['user_id'] ?>" class="btn">Request Exchange</a>
                                    <a href="profile.php?id=<?= $row['user_id'] ?>" class="btn btn-outline">View Profile</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>