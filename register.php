<?php
require_once 'config.php';
if (current_user()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $error = 'Enter your name, a valid email, and a password with at least 8 characters.';
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'student')");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $id = (int)db()->lastInsertId();
            $_SESSION['user'] = ['user_id' => $id, 'name' => $name, 'email' => $email, 'role' => 'student', 'profile_photo' => null];
            log_activity($id, 'Created an account');
            redirect('dashboard.php');
        } catch (PDOException $exception) {
            $error = $exception->getCode() === '23000' ? 'That email is already registered.' : 'Unable to create your account. Check the database connection.';
        }
    }
}
$pageTitle = 'Create account'; require 'header.php';
?>
<section class="auth-layout"><div class="auth-story"><div class="story-kicker"><span class="online-dot"></span> FOUNDATION UNIVERSITY · CAMPUS COMMUNITY</div><div class="story-copy"><p class="eyebrow">SMALL ACTS. BIG RELIEF.</p><h1>Be part of<br>the <em>good</em><br>that happens.</h1><p>A found ID, a returned notebook, a familiar face. It all starts with community.</p></div><div class="story-art"><div class="art-sun"></div><div class="art-building"><div class="art-roof"></div><div class="art-columns"><i></i><i></i><i></i><i></i></div><div class="art-steps"></div></div><div class="art-tree tree-one"></div><div class="art-tree tree-two"></div><div class="art-ground"></div><div class="art-leaf leaf-one">✦</div><div class="art-leaf leaf-two">✦</div></div><div class="story-bottom"><span class="story-icon">♡</span><span><strong>A kinder campus starts here.</strong><small>Report it. Find it. Return it.</small></span><span class="story-dots">● ● ●</span></div></div>
<div class="auth-panel"><div class="auth-panel-inner"><span class="mobile-brand"><span class="brand-symbol">F</span> CampusFind</span><div class="auth-heading"><span class="auth-emblem">✦</span><p class="eyebrow">JOIN THE CAMPUS COMMUNITY</p><h2>Create your account</h2><p>Students helping students, one item at a time.</p></div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Full name<input name="name" maxlength="120" placeholder="Your name" required value="<?= e($_POST['name'] ?? '') ?>"></label><label>School email<input type="email" name="email" maxlength="190" placeholder="you@school.edu" required value="<?= e($_POST['email'] ?? '') ?>"></label><label>Create password<input type="password" name="password" minlength="8" placeholder="At least 8 characters" required></label><button class="button full">Create account <span>→</span></button></form><p class="muted center">Already registered? <a href="login.php">Sign in</a></p><p class="privacy-note">Staff accounts are created by a CampusFind administrator.</p></div></div></section>
<?php require 'footer.php'; ?>
