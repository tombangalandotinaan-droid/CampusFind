<?php
$pageTitle = $pageTitle ?? APP_NAME;
$user = current_user();
$noticeCount = 0;
if ($user) {
    $n = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $n->execute([$user['user_id']]);
    $noticeCount = (int)$n->fetchColumn();
}
$initial = strtoupper(substr($user['name'] ?? 'C', 0, 1));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#8b0000">
  <title><?= e($pageTitle) ?> · <?= APP_NAME ?></title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $user ? 'signed-in' : 'signed-out' ?>">
<?php if ($user): ?>
<div class="app-shell">
  <aside class="sidebar">
    <a class="brand" href="dashboard.php"><span class="brand-symbol">F</span><span>CampusFind<small>FOUNDATION UNIVERSITY</small></span></a>
    <div class="sidebar-label">YOUR CAMPUS</div>
    <nav class="side-nav">
      <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF'])==='dashboard.php'?'active':'' ?>"><span>⌂</span> Dashboard</a>
      <a href="items.php" class="<?= basename($_SERVER['PHP_SELF'])==='items.php'?'active':'' ?>"><span>⌕</span> Explore items</a>
      <a href="report.php" class="<?= basename($_SERVER['PHP_SELF'])==='report.php'?'active':'' ?>"><span>＋</span> Create a report</a>
      <a href="my_reports.php" class="<?= basename($_SERVER['PHP_SELF'])==='my_reports.php'?'active':'' ?>"><span>▤</span> My reports</a>
      <a href="claims.php" class="<?= basename($_SERVER['PHP_SELF'])==='claims.php'?'active':'' ?>"><span>♡</span> My claims<?php if($noticeCount): ?><b class="side-count"><?= $noticeCount ?></b><?php endif; ?></a>
    </nav>
    <?php if (in_array($user['role'], ['admin','security_guard'], true)): ?>
      <div class="sidebar-label">STAFF DESK</div>
      <nav class="side-nav"><a href="manage_claims.php" class="<?= basename($_SERVER['PHP_SELF'])==='manage_claims.php'?'active':'' ?>"><span>✓</span> Review claims</a>
      <?php if ($user['role']==='admin'): ?><a href="users.php" class="<?= basename($_SERVER['PHP_SELF'])==='users.php'?'active':'' ?>"><span>♧</span> Manage users</a><?php endif; ?></nav>
    <?php endif; ?>
    <div class="sidebar-help"><span class="help-orb">✦</span><strong>Found something?</strong><p>A small report can make someone's whole day.</p><a href="report.php">Share it with campus <span>→</span></a></div>
    <div class="sidebar-bottom"><span class="online-dot"></span> Campus community is here</div>
  </aside>
  <div class="app-main">
    <header class="workspace-bar">
      <form class="global-search" action="items.php" method="get"><span>⌕</span><input name="q" placeholder="Search items, places, and reports" aria-label="Search items"><kbd>↵</kbd></form>
      <div class="workspace-actions"><a class="icon-action" href="claims.php" aria-label="Notifications">♧<?php if($noticeCount): ?><i><?= $noticeCount ?></i><?php endif; ?></a><span class="top-divider"></span><a class="profile-shortcut" href="profile.php"><span class="avatar avatar-small"><?php if(!empty($user['profile_photo'])): ?><img src="<?= e($user['profile_photo']) ?>" alt=""><?php else: ?><?= e($initial) ?><?php endif; ?></span><span><strong><?= e($user['name']) ?></strong><small><?= e(ucwords(str_replace('_',' ',$user['role']))) ?></small></span><b class="profile-chevron">⌄</b></a></div>
    </header>
    <main class="container">
<?php else: ?>
<header class="public-bar"><a class="brand" href="login.php"><span class="brand-symbol">F</span><span>CampusFind<small>FOUNDATION UNIVERSITY</small></span></a><span class="public-note">A little kindness goes a long way.</span></header>
<main class="public-main">
<?php endif; ?>
<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert <?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endif; ?>
