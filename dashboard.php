<?php
require_once 'config.php'; $user = require_login();
$stats = [
  'lost' => (int)db()->query("SELECT COUNT(*) FROM items WHERE item_type='lost' AND status='open'")->fetchColumn(),
  'found' => (int)db()->query("SELECT COUNT(*) FROM items WHERE item_type='found' AND status IN ('open','pending_claim')")->fetchColumn(),
  'mine' => 0,
];
$s = db()->prepare('SELECT COUNT(*) FROM items WHERE user_id=?'); $s->execute([$user['user_id']]); $stats['mine'] = (int)$s->fetchColumn();
$recent = db()->query("SELECT i.*, c.category_name, u.name AS reporter FROM items i LEFT JOIN categories c USING(category_id) JOIN users u USING(user_id) WHERE i.status IN ('open','pending_claim') ORDER BY i.created_at DESC LIMIT 6")->fetchAll();
$pageTitle = 'Dashboard'; require 'header.php';
?>
<section class="welcome"><div><p class="eyebrow">FOUNDATION UNIVERSITY · LOST & FOUND</p><h1>Good day, <?= e(explode(' ', $user['name'])[0]) ?>.</h1><p>Search campus reports or let the community know what you lost or found.</p></div><a class="button" href="report.php">＋ Report an item</a></section>
<section class="stats"><a href="items.php?type=lost" class="stat"><span class="stat-icon amber">↗</span><div><strong><?= $stats['lost'] ?></strong><span>Open lost reports</span></div></a><a href="items.php?type=found" class="stat"><span class="stat-icon green">⌕</span><div><strong><?= $stats['found'] ?></strong><span>Items found</span></div></a><a href="my_reports.php" class="stat"><span class="stat-icon blue">▤</span><div><strong><?= $stats['mine'] ?></strong><span>Your reports</span></div></a></section>
<section class="section-head"><div><p class="eyebrow">RECENT ACTIVITY</p><h2>Recently reported</h2></div><a href="items.php">Browse all items →</a></section>
<?php require 'item_cards.php'; ?>
<?php require 'footer.php'; ?>
