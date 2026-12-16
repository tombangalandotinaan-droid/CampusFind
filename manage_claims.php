<?php
require_once 'config.php'; $staff=require_staff();
if ($_SERVER['REQUEST_METHOD']==='POST') { check_csrf(); $claimId=(int)($_POST['claim_id']??0); $decision=$_POST['decision']??''; $notes=trim($_POST['review_notes']??'');
  if (!in_array($decision,['approved','rejected','returned'],true)) { flash('Invalid review action.','error'); redirect('manage_claims.php'); }
  $pdo=db(); $pdo->beginTransaction();
  try { $s=$pdo->prepare('SELECT c.*, i.item_name, i.user_id AS reporter_id, i.item_type FROM claims c JOIN items i USING(item_id) WHERE c.claim_id=? FOR UPDATE'); $s->execute([$claimId]); $claim=$s->fetch();
    if (!$claim) throw new RuntimeException('Claim not found.');
    if ($decision==='returned') {
      if ($claim['claim_status']!=='approved') throw new RuntimeException('Approve the claim before recording an item return.');
      $pdo->prepare('INSERT INTO item_returns (item_id, claim_id, released_by, notes) VALUES (?, ?, ?, ?)')->execute([$claim['item_id'],$claimId,$staff['user_id'],$notes?:null]);
      $pdo->prepare("UPDATE items SET status='returned' WHERE item_id=?")->execute([$claim['item_id']]);
    } else {
      if ($claim['claim_status']!=='pending') throw new RuntimeException('This request has already been reviewed.');
      $pdo->prepare('UPDATE claims SET claim_status=?, reviewed_by=?, reviewed_at=NOW(), review_notes=? WHERE claim_id=?')->execute([$decision,$staff['user_id'],$notes?:null,$claimId]);
      if ($decision==='approved') {
        $pdo->prepare("UPDATE items SET status='pending_claim' WHERE item_id=?")->execute([$claim['item_id']]);
        $others=$pdo->prepare("SELECT claim_id, student_id FROM claims WHERE item_id=? AND claim_status='pending' AND claim_id<>?");
        $others->execute([$claim['item_id'],$claimId]);
        foreach ($others->fetchAll() as $other) {
          $pdo->prepare("UPDATE claims SET claim_status='rejected', reviewed_by=?, reviewed_at=NOW(), review_notes='Another claim was approved first.' WHERE claim_id=?")->execute([$staff['user_id'],$other['claim_id']]);
          notify_user((int)$other['student_id'],'Your claim for ' . $claim['item_name'] . ' was closed because another claim was approved first.');
        }
      }
      else { $remain=$pdo->prepare("SELECT COUNT(*) FROM claims WHERE item_id=? AND claim_status='pending' AND claim_id<>?"); $remain->execute([$claim['item_id'],$claimId]); if (!(int)$remain->fetchColumn()) $pdo->prepare("UPDATE items SET status='open' WHERE item_id=? AND status='pending_claim'")->execute([$claim['item_id']]); }
    }
    $message = $decision==='returned' ? 'Your item ' . $claim['item_name'] . ' has been marked as returned.' : 'Your claim for ' . $claim['item_name'] . ' was ' . $decision . ($notes ? ': ' . $notes : '.');
    notify_user((int)$claim['student_id'],$message);
    log_activity((int)$staff['user_id'], ucfirst($decision) . ' claim #' . $claimId); $pdo->commit(); flash($decision==='returned' ? 'Item return recorded.' : 'Claim ' . $decision . '.');
  } catch (Throwable $e) { $pdo->rollBack(); flash($e instanceof RuntimeException ? $e->getMessage() : 'Could not update the claim.', 'error'); }
  redirect('manage_claims.php');
}
$rows=db()->query("SELECT c.*, i.item_name, i.location, u.name AS student_name, u.email AS student_email FROM claims c JOIN items i USING(item_id) JOIN users u ON u.user_id=c.student_id WHERE c.claim_status='pending' OR (c.claim_status='approved' AND i.status<>'returned') ORDER BY (c.claim_status='pending') DESC, c.created_at ASC")->fetchAll();
$pageTitle='Review claims'; require 'header.php';
?>
<div class="page-heading"><p class="eyebrow">STAFF WORKSPACE</p><h1>Review claims</h1><p class="muted">Review ownership details. Approved claims still require in-person identity and item verification.</p></div>
<?php if (!$rows): ?><div class="empty"><h3>All caught up</h3><p>There are no claims waiting for review.</p></div><?php else: ?><div class="claim-list"><?php foreach($rows as $r): ?><article class="review-card"><div class="review-top"><div><span class="eyebrow">CLAIM #<?= (int)$r['claim_id'] ?> · <?= date('M j, Y g:i a',strtotime($r['created_at'])) ?></span><h2><?= e($r['item_name']) ?></h2><p class="muted">Reported at <?= e($r['location']) ?></p></div><span class="status <?= e($r['claim_status']) ?>"><?= e(ucfirst($r['claim_status'])) ?></span></div><div class="claim-proof"><strong><?= e($r['student_name']) ?></strong> · <a href="mailto:<?= e($r['student_email']) ?>"><?= e($r['student_email']) ?></a><p><?= nl2br(e($r['claim_description'])) ?></p></div><form method="post" class="review-actions"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="claim_id" value="<?= (int)$r['claim_id'] ?>"><input name="review_notes" placeholder="Optional note for the student"><?php if($r['claim_status']==='pending'): ?><button class="button" name="decision" value="approved">Approve</button><button class="button danger" name="decision" value="rejected">Reject</button><?php else: ?><button class="button" name="decision" value="returned">Record item returned</button><?php endif; ?></form></article><?php endforeach; ?></div><?php endif; ?>
<?php require 'footer.php'; ?>
