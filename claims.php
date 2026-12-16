<?php
require_once 'config.php'; $user=require_login();
$stmt=db()->prepare('SELECT c.*, i.item_name, i.location, i.item_type, i.status AS item_status, u.name AS student_name FROM claims c JOIN items i USING(item_id) JOIN users u ON u.user_id=c.student_id WHERE c.student_id=? ORDER BY c.created_at DESC'); $stmt->execute([$user['user_id']]); $rows=$stmt->fetchAll();
$n=db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?'); $n->execute([$user['user_id']]);
$pageTitle='My claims'; require 'header.php';
?>
<div class="page-heading"><p class="eyebrow">CLAIM TRACKING</p><h1>My claims</h1><p class="muted">See updates on items you have requested to claim.</p></div>
<?php if (!$rows): ?><div class="empty"><h3>No claim requests yet</h3><p>When you find an item that belongs to you, submit a claim request from its report.</p><a class="button" href="items.php?type=found">Browse found items</a></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Item</th><th>Your details</th><th>Submitted</th><th>Status</th><th>Review notes</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><a href="item.php?id=<?= (int)$r['item_id'] ?>"><?= e($r['item_name']) ?></a><small><?= e($r['location']) ?></small></td><td class="truncate"><?= e($r['claim_description']) ?></td><td><?= date('M j, Y',strtotime($r['created_at'])) ?></td><td><span class="status <?= e($r['claim_status']) ?>"><?= e(ucfirst($r['claim_status'])) ?></span></td><td><?= e($r['review_notes'] ?: '—') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php require 'footer.php'; ?>
