<?php
require_once 'config.php';
requireLogin();

$user_id = $_GET['id'] ?? getCurrentUserId();
$is_own_profile = ($user_id == getCurrentUserId());

$error = '';
$success = '';

// Handle Profile Updates
if ($is_own_profile && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $remove_avatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] == '1';

    if (empty($name)) {
        $error = "Name cannot be empty.";
    } else {
        // Fetch current user image
        $cur_stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
        $cur_stmt->execute([$user_id]);
        $current_image = $cur_stmt->fetchColumn();
        $final_image = $current_image;

        // Check if user requested to remove picture
        if ($remove_avatar) {
            deleteAvatarFile($current_image);
            $final_image = null;
        }

        // Check if new avatar uploaded
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $avatar_error = null;
            $uploaded = handleAvatarUpload($_FILES['profile_image'], $avatar_error, $final_image);
            if ($uploaded === false) {
                $error = $avatar_error;
            } else {
                $final_image = $uploaded;
            }
        }

        $timezone = trim($_POST['timezone'] ?? '');
        if (!isValidTimezone($timezone)) {
            $timezone = null;
        }

        if (!$error) {
            $up_stmt = $pdo->prepare("UPDATE users SET name = ?, bio = ?, profile_image = ?, timezone = ? WHERE id = ?");
            $up_stmt->execute([$name, $bio, $final_image, $timezone, $user_id]);
            $success = "Your profile has been updated successfully!";
        }
    }
}

// Fetch User Info
$stmt = $pdo->prepare("SELECT id, name, bio, profile_image, timezone, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    die("User not found.");
}

// Fetch Skills
$stmt = $pdo->prepare("SELECT * FROM skills WHERE user_id = ?");
$stmt->execute([$user_id]);
$skills = $stmt->fetchAll();

// Fetch Active Requests (Requirements)
$stmt = $pdo->prepare("SELECT * FROM requirements WHERE user_id = ? AND status = 'Active'");
$stmt->execute([$user_id]);
$requirements = $stmt->fetchAll();

// Fetch Exchange Stats
$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM exchanges WHERE (sender_id = ? OR receiver_id = ?) GROUP BY status");
$stmt->execute([$user_id, $user_id]);
$stats = [];
while ($row = $stmt->fetch()) {
    $stats[$row['status']] = $row['count'];
}

include 'includes/header.php';
?>

<?php if ($error) echo "<div class='alert alert-error mb-6'>$error</div>"; ?>
<?php if ($success) echo "<div class='alert alert-success mb-6'>$success</div>"; ?>

<div class="card mb-6" style="padding: var(--space-8);">
    <div class="flex gap-6 stack-mobile align-center mb-6 border-b pb-6" style="border-bottom: 1px solid var(--border); padding-bottom: var(--space-6);">
        <div style="flex-shrink: 0;">
            <?= renderUserAvatar($user['profile_image'], $user['name'], 90) ?>
        </div>
        <div style="flex-grow: 1; text-align: left;" class="w-full">
            <div class="space-between stack-mobile align-center mb-2">
                <h1 style="margin: 0;"><?= htmlspecialchars($user['name']) ?></h1>
                <div>
                    <?php if (!$is_own_profile): ?>
                        <a href="exchange_request.php?receiver_id=<?= $user_id ?>" class="btn">Request Exchange</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline" id="toggleEditBtn" onclick="toggleEditProfile()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px; vertical-align: text-bottom;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                            Edit Profile
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <p class="mt-2 text-muted" style="font-size: 1.1rem;"><?= htmlspecialchars($user['bio'] ?: 'No bio provided.') ?></p>
            <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 6px; display: flex; gap: 12px; flex-wrap: wrap;">
                <span>📅 Member since <?= htmlspecialchars(formatUserDate($user['created_at'])) ?></span>
                <span>🌐 Timezone: <strong><?= htmlspecialchars(!empty($user['timezone']) ? $user['timezone'] : 'Auto-detected (' . getUserTimezone() . ')') ?></strong></span>
            </div>
        </div>
    </div>

    <?php if ($is_own_profile): ?>
        <!-- Edit Profile Section (Collapsible) -->
        <div id="editProfileSection" style="display: <?= ($error && isset($_POST['update_profile'])) ? 'block' : 'none' ?>; background: var(--bg); border: 1px solid var(--border); border-radius: var(--radius-md); padding: var(--space-6); margin-bottom: var(--space-6);">
            <div class="space-between align-center mb-4">
                <h3 style="margin: 0;">Edit Your Profile</h3>
                <button type="button" class="btn btn-outline" style="padding: 2px 8px; font-size: 0.8rem;" onclick="toggleEditProfile()">Cancel</button>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update_profile" value="1">
                
                <!-- Avatar Editing with Live Preview -->
                <div class="flex align-center gap-6 stack-mobile mb-6" style="background: var(--surface); padding: var(--space-4); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                    <div id="profileAvatarPreviewContainer" style="flex-shrink: 0; text-align: center;">
                        <div id="profileAvatarPreviewWrapper" style="width: 80px; height: 80px; border-radius: 50%; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; border: 2px dashed var(--border-hover);">
                            <?php if ($user['profile_image'] && getUserAvatarUrl($user['profile_image'])): ?>
                                <img id="profileAvatarImg" src="<?= htmlspecialchars(getUserAvatarUrl($user['profile_image'])) ?>" alt="Current Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <img id="profileAvatarImg" src="" alt="Avatar Preview" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                <div id="profileAvatarPlaceholder" class="avatar-fallback" style="width: 80px; height: 80px; font-size: 2rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: var(--primary); color: white;">
                                    <?= strtoupper(substr(htmlspecialchars($user['name']), 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div style="flex-grow: 1;">
                        <label style="display: block; font-weight: 500; margin-bottom: 6px;">Profile Picture</label>
                        <input type="file" name="profile_image" id="editProfileImageInput" accept="image/jpeg,image/png,image/webp,image/jpg" style="display: none;">
                        <div class="flex gap-2 stack-mobile align-center mb-2">
                            <button type="button" class="btn btn-outline" style="font-size: 0.85rem; padding: 6px 14px;" onclick="document.getElementById('editProfileImageInput').click();">
                                Choose New Picture
                            </button>
                            <?php if ($user['profile_image']): ?>
                                <label style="font-size: 0.85rem; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; color: var(--error);">
                                    <input type="checkbox" name="remove_avatar" value="1" id="removeAvatarCheck" onchange="toggleRemoveAvatar(this)">
                                    Remove current picture
                                </label>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted" style="display: block; font-size: 0.75rem;">Supported: JPG, PNG, WEBP &bull; Max 3MB</small>
                    </div>
                </div>

                <div class="form-group mb-4">
                    <label>Full Name</label>
                    <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($user['name']) ?>">
                </div>

                <div class="form-group mb-4">
                    <label>Bio</label>
                    <textarea name="bio" class="form-control" rows="3" placeholder="Tell other students what you're passionate about..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                </div>

                <div class="form-group mb-6">
                    <label>Timezone Preference</label>
                    <select name="timezone" class="form-control">
                        <option value="">Auto-detect from browser (Current: <?= htmlspecialchars(getUserTimezone()) ?>)</option>
                        <?php foreach (getCommonTimezones() as $region => $tzList): ?>
                            <optgroup label="<?= htmlspecialchars($region) ?>">
                                <?php foreach ($tzList as $tzVal => $tzLabel): ?>
                                    <option value="<?= htmlspecialchars($tzVal) ?>" <?= (!empty($user['timezone']) && $user['timezone'] === $tzVal) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tzLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted text-xs" style="display: block; margin-top: 4px;">
                        Dates and times across exchanges, sessions, and messages will be displayed in your chosen timezone.
                    </small>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="btn">Save Changes</button>
                    <button type="button" class="btn btn-outline" onclick="toggleEditProfile()">Cancel</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="profile-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
        <!-- Left Column: Skills & Requirements -->
        <div>
            <h3 class="mb-4">Skills</h3>
            <?php if(empty($skills)): ?>
                <p class="text-muted text-sm">No skills listed.</p>
            <?php else: ?>
                <div class="mb-6">
                    <?php foreach ($skills as $skill): ?>
                        <span class="skill-tag">
                            <?= htmlspecialchars($skill['skill_name']) ?> <span class="text-muted ml-1" style="margin-left: 4px; font-size: 0.8em; opacity: 0.7;">(<?= $skill['level'] ?>)</span>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h3 class="mb-4 mt-6">Active Learning Goals</h3>
            <?php if(empty($requirements)): ?>
                <p class="text-muted text-sm">No active requirements.</p>
            <?php else: ?>
                <ul style="list-style: none; padding: 0;">
                    <?php foreach ($requirements as $req): ?>
                        <li class="mb-2" style="background: var(--bg); padding: var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                            <span style="color: #DC2626;">🎯 Wants to learn:</span> <strong><?= htmlspecialchars($req['want_to_learn']) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Right Column: Stats & Feedback -->
        <div>
            <h3 class="mb-4">Exchange Stats</h3>
            <div class="flex gap-4 mb-6">
                <div style="background: var(--bg); padding: var(--space-4); border-radius: var(--radius-md); border: 1px solid var(--border); flex: 1; text-align: center;">
                    <h2 style="margin: 0; color: var(--primary);"><?= $stats['Completed'] ?? 0 ?></h2>
                    <span class="text-sm text-muted">Completed</span>
                </div>
                <div style="background: var(--bg); padding: var(--space-4); border-radius: var(--radius-md); border: 1px solid var(--border); flex: 1; text-align: center;">
                    <h2 style="margin: 0; color: var(--warning);"><?= $stats['Active'] ?? 0 ?></h2>
                    <span class="text-sm text-muted">Active</span>
                </div>
            </div>

            <!-- Feedback Section -->
            <?php
            $stmt = $pdo->prepare("SELECT f.*, u.name as reviewer_name FROM feedback f JOIN users u ON f.reviewer_id = u.id WHERE f.reviewee_id = ? ORDER BY f.created_at DESC LIMIT 5");
            $stmt->execute([$user_id]);
            $feedbacks = $stmt->fetchAll();
            ?>
            <h3 class="mb-4 mt-6">Recent Feedback</h3>
            <?php if (empty($feedbacks)): ?>
                <p class="text-muted text-sm">No feedback yet.</p>
            <?php else: ?>
                <div class="flex-col gap-4">
                    <?php foreach ($feedbacks as $fb): ?>
                        <div style="background: var(--bg); padding: var(--space-4); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                            <div class="space-between mb-2">
                                <strong style="font-size: 0.95rem;"><?= htmlspecialchars($fb['reviewer_name']) ?></strong>
                                <span style="color: #F59E0B; font-size: 0.9rem;">
                                    <?= str_repeat('★', $fb['rating']) ?><span style="color: var(--border-hover);"><?= str_repeat('★', 5 - $fb['rating']) ?></span>
                                </span>
                            </div>
                            <p class="text-sm mb-2" style="color: var(--text-main); font-style: italic;">"<?= htmlspecialchars($fb['review_text']) ?>"</p>
                            <small class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars(formatUserDate($fb['created_at'])) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($is_own_profile): ?>
<script>
function toggleEditProfile() {
    const sec = document.getElementById('editProfileSection');
    if (sec) {
        const isHidden = sec.style.display === 'none' || sec.style.display === '';
        sec.style.display = isHidden ? 'block' : 'none';
        if (isHidden) {
            sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const editImgInput = document.getElementById('editProfileImageInput');
    const avatarImg = document.getElementById('profileAvatarImg');
    const avatarPlaceholder = document.getElementById('profileAvatarPlaceholder');
    const removeCheck = document.getElementById('removeAvatarCheck');

    if (editImgInput) {
        editImgInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                if (file.size > 3 * 1024 * 1024) {
                    alert('Image size must be less than 3MB.');
                    this.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (avatarImg) {
                        avatarImg.src = e.target.result;
                        avatarImg.style.display = 'block';
                        avatarImg.style.opacity = '1';
                    }
                    if (avatarPlaceholder) {
                        avatarPlaceholder.style.display = 'none';
                    }
                    if (removeCheck) {
                        removeCheck.checked = false;
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

    window.toggleRemoveAvatar = function(checkbox) {
        if (checkbox.checked) {
            if (avatarImg) {
                avatarImg.style.opacity = '0.3';
            }
            if (editImgInput) {
                editImgInput.value = '';
            }
        } else {
            if (avatarImg) {
                avatarImg.style.opacity = '1';
            }
        }
    };
});
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>