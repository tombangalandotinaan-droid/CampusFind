<?php
require_once 'config.php';
if (current_user()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $stmt = db()->prepare('SELECT user_id, name, email, password, role, is_active, profile_photo FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]); $account = $stmt->fetch();
    if ($account && $account['is_active'] && password_verify($_POST['password'] ?? '', $account['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['user_id' => (int)$account['user_id'], 'name' => $account['name'], 'email' => $account['email'], 'role' => $account['role'], 'profile_photo' => $account['profile_photo']];
        log_activity((int)$account['user_id'], 'Signed in');
        redirect('dashboard.php');
    }
    $error = 'Email or password is incorrect, or this account is inactive.';
}
$pageTitle = 'Sign in'; require 'header.php';
?>
<section class="auth-layout"><div class="auth-story"><div class="story-kicker"><span class="online-dot"></span> FOUNDATION UNIVERSITY · CAMPUS COMMUNITY</div><div class="story-copy"><p class="eyebrow">LOST SOMETHING?</p><h1>Let's help it<br>find its way <em>home.</em></h1><p>One campus. One community. A better chance of finding what matters to you.</p></div><div class="story-art"><div class="art-sun"></div><div class="art-building"><div class="art-roof"></div><div class="art-columns"><i></i><i></i><i></i><i></i></div><div class="art-steps"></div></div><div class="art-tree tree-one"></div><div class="art-tree tree-two"></div><div class="art-ground"></div><div class="art-leaf leaf-one">✦</div><div class="art-leaf leaf-two">✦</div></div><div class="story-bottom"><span class="story-icon">✦</span><span><strong>Every item has a way back.</strong><small>Join students helping students.</small></span><span class="story-dots">● ● ●</span></div></div>
<div class="auth-panel"><div class="auth-panel-inner"><span class="mobile-brand"><span class="brand-symbol">F</span> CampusFind</span><div class="auth-heading"><span class="auth-emblem">⌖</span><p class="eyebrow">YOUR CAMPUS, CONNECTED</p><h2>Welcome back</h2><p>Sign in to pick up where you left off.</p></div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>School email<input type="email" name="email" autocomplete="username" placeholder="you@school.edu" required value="<?= e($_POST['email'] ?? '') ?>"></label><label>Password<input type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required></label><button class="button full">Sign in <span>→</span></button></form><div class="auth-divider"><span></span><small>YOUR COMMUNITY AWAITS</small><span></span></div><div class="campus-tags"><span>⌂ &nbsp;Students</span><span>✦ &nbsp;Security</span><span>♡ &nbsp;Community</span></div><p class="muted center">New to CampusFind? <a href="register.php">Create a student account</a></p><p class="privacy-note">By continuing, you agree to use CampusFind responsibly and respect the privacy of other students.</p></div></div></section>
<?php require 'footer.php'; ?>
