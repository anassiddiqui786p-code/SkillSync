<?php
require_once 'config.php';
include 'includes/header.php';
?>

<div style="text-align: center; padding: var(--space-12) 0; margin-bottom: var(--space-8);">
    <h1 style="font-size: 3.5rem; margin-bottom: var(--space-4); letter-spacing: -1px;">Exchange what you know.<br><span style="color: var(--primary);">Learn what you don't.</span></h1>
    <p style="font-size: 1.25rem; color: var(--text-muted); max-width: 600px; margin: 0 auto var(--space-8);">
        SkillSync connects students who want to learn with students who can teach. 
        Trade your expertise for the skills you need to succeed.
    </p>
    <div class="flex gap-4" style="justify-content: center;">
        <?php if (isLoggedIn()): ?>
            <a href="explore.php" class="btn" style="font-size: 1.1rem; padding: var(--space-4) var(--space-8);">Explore Skills</a>
            <a href="my_skills.php" class="btn btn-outline" style="font-size: 1.1rem; padding: var(--space-4) var(--space-8);">My Skills</a>
        <?php else: ?>
            <a href="register.php" class="btn" style="font-size: 1.1rem; padding: var(--space-4) var(--space-8);">Get Started</a>
            <a href="login.php" class="btn btn-outline" style="font-size: 1.1rem; padding: var(--space-4) var(--space-8);">Login</a>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-8 text-center" style="padding: var(--space-8); background: var(--surface);">
    <h2 class="mb-4">What is SkillSync?</h2>
    <p style="max-width: 700px; margin: 0 auto; font-size: 1.1rem; color: var(--text-main); line-height: 1.6;">
        SkillSync is a platform built for students to democratize learning. 
        Instead of paying for expensive tutors, you can exchange your own skills. 
        Are you great at React but struggling with Spanish? Find someone who is great at Spanish and wants to learn React. It's that simple.
    </p>
</div>

<div class="profile-grid" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: var(--space-6); margin-bottom: var(--space-12);">
    <div class="card" style="text-align: center; padding: var(--space-6);">
        <div style="font-size: 2.5rem; margin-bottom: var(--space-4);">🔍</div>
        <h3 class="mb-2">Explore Skills</h3>
        <p class="text-muted text-sm">Browse skills offered by other students. Discover people and find the perfect exchange partner.</p>
    </div>
    <div class="card" style="text-align: center; padding: var(--space-6);">
        <div style="font-size: 2.5rem; margin-bottom: var(--space-4);">🤝</div>
        <h3 class="mb-2">Exchange</h3>
        <p class="text-muted text-sm">Send a request to exchange skills. Once accepted, you can coordinate your learning goals.</p>
    </div>
    <div class="card" style="text-align: center; padding: var(--space-6);">
        <div style="font-size: 2.5rem; margin-bottom: var(--space-4);">📅</div>
        <h3 class="mb-2">Sessions & Meetings</h3>
        <p class="text-muted text-sm">Use our built-in chat to discuss, propose a session date and time, and share meeting links easily.</p>
    </div>
</div>

<div style="background: var(--bg); padding: var(--space-8); border-radius: var(--radius-lg); margin-bottom: var(--space-12); text-align: center;">
    <h2 class="mb-8">How SkillSync Works</h2>
    <div class="profile-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: var(--space-6); text-align: left;">
        <div>
            <span class="badge mb-2" style="background: var(--primary); color: white;">1</span>
            <h4>Create your profile</h4>
            <p class="text-muted text-sm">Add your bio and the skills you can teach.</p>
        </div>
        <div>
            <span class="badge mb-2" style="background: var(--primary); color: white;">2</span>
            <h4>Find someone</h4>
            <p class="text-muted text-sm">Explore skills or post what you want to learn.</p>
        </div>
        <div>
            <span class="badge mb-2" style="background: var(--primary); color: white;">3</span>
            <h4>Connect and chat</h4>
            <p class="text-muted text-sm">Send an exchange request and start a conversation.</p>
        </div>
        <div>
            <span class="badge mb-2" style="background: var(--primary); color: white;">4</span>
            <h4>Exchange skills</h4>
            <p class="text-muted text-sm">Schedule a session and learn together.</p>
        </div>
    </div>
</div>

<div style="text-align: center; padding: var(--space-8) 0; margin-bottom: var(--space-8);">
    <h2 class="mb-6">Ready to exchange skills?</h2>
    <?php if (isLoggedIn()): ?>
        <a href="explore.php" class="btn" style="font-size: 1.2rem; padding: var(--space-4) var(--space-12);">Explore Skills Now</a>
    <?php else: ?>
        <a href="register.php" class="btn" style="font-size: 1.2rem; padding: var(--space-4) var(--space-12);">Get Started Now</a>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>