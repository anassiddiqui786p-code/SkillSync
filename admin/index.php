<?php
require_once '../config.php';
requireAdmin();

// Dashboard Statistics
$stats = [];

$stmt = $pdo->query("SELECT COUNT(*) FROM users");
$stats['total_users'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_verified = TRUE");
$stats['verified_users'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM skills");
$stats['total_skills'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM exchanges");
$stats['total_exchanges'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM exchanges WHERE status = 'Completed'");
$stats['completed_exchanges'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM sessions");
$stats['total_sessions'] = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Pending'");
$stats['pending_reports'] = $stmt->fetchColumn();

include 'includes/admin_header.php';
?>

<div class="page-header mb-8">
    <h1>Dashboard</h1>
    <p>Overview of SkillSync platform activity.</p>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: var(--space-6); margin-bottom: var(--space-8);">
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center;">
        <h2 style="margin: 0; font-size: 2.5rem; color: var(--primary);"><?= $stats['total_users'] ?></h2>
        <span class="text-muted text-sm">Total Users</span>
    </div>
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center;">
        <h2 style="margin: 0; font-size: 2.5rem; color: var(--success);"><?= $stats['verified_users'] ?></h2>
        <span class="text-muted text-sm">Verified Users</span>
    </div>
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center;">
        <h2 style="margin: 0; font-size: 2.5rem; color: var(--info, #3B82F6);"><?= $stats['total_skills'] ?></h2>
        <span class="text-muted text-sm">Skills Listed</span>
    </div>
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center;">
        <h2 style="margin: 0; font-size: 2.5rem; color: var(--primary);"><?= $stats['total_exchanges'] ?></h2>
        <span class="text-muted text-sm">Exchange Requests</span>
    </div>
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center;">
        <h2 style="margin: 0; font-size: 2.5rem; color: var(--success);"><?= $stats['completed_exchanges'] ?></h2>
        <span class="text-muted text-sm">Completed Exchanges</span>
    </div>
    <div class="card" style="margin: 0; padding: var(--space-6); text-align: center;">
        <h2 style="margin: 0; font-size: 2.5rem; color: var(--warning);"><?= $stats['pending_reports'] ?></h2>
        <span class="text-muted text-sm">Pending Reports</span>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);" class="profile-grid">
    <div class="card">
        <h3 class="mb-4">Recent Activity</h3>
        <p class="text-muted text-sm">Detailed activity streams will appear here.</p>
    </div>
    <div class="card">
        <h3 class="mb-4">System Alerts</h3>
        <?php if ($stats['pending_reports'] > 0): ?>
            <div class="alert alert-warning">
                You have <?= $stats['pending_reports'] ?> pending reports to review.
            </div>
        <?php else: ?>
            <div class="alert alert-success" style="background: var(--success-bg); color: var(--success); border-color: #A7F3D0;">
                All systems clear. No pending reports.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>