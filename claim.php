<?php
require_once 'config.php'; $user = require_login(); $itemId = filter_input(INPUT_GET, 'item_id', FILTER_VALIDATE_INT); $error = '';
$s = db()->prepare("SELECT * FROM items WHERE item_id=? AND item_type='found' AND status='open'"); $s->execute([$itemId ?: 0]); $item = $s->fetch();
if (!$item || (int)$item['user_id']===(int)$user['user_id']) { flash('That found item is not available for a claim.', 'error'); redirect('items.php'); }
if ($_SERVER['REQUEST_METHOD']==='POST') { check_csrf(); $description=trim($_POST['claim_description']??'');
  if (strlen($description)<10) $error='Please provide at least 10 characters explaining how you can identify the item.';
  else {
    $check=db()->prepare("SELECT claim_id FROM claims WHERE item_id=? AND student_id=? AND claim_status IN ('pending','approved')"); $check->execute([$itemId,$user['user_id']]);
    if ($check->fetch()) $error='You already have an active request for this item.';
    else { $ins=db()->prepare("INSERT INTO claims (item_id,student_id,claim_description) VALUES (?,?,?)"); $ins->execute([$itemId,$user['user_id'],$description]); db()->prepare("UPDATE items SET status='pending_claim' WHERE item_id=?")->execute([$itemId]); notify_user((int)$item['user_id'], $user['name'] . ' submitted a claim for ' . $item['item_name'] . '.'); log_activity((int)$user['user_id'],'Submitted a claim for item #' . $itemId); flash('Your claim was submitted for review.'); redirect('claims.php'); }
  }
}
$pageTitle='Request a claim'; require 'header.php';
?>
<div class="page-heading"><p class="eyebrow">OWNERSHIP VERIFICATION</p><h1>Request to claim</h1><p class="muted">Describe details only the owner would know. Staff will verify in person before release.</p></div><div class="form-card"><div class="claim-item"><span class="badge found">Found</span><strong><?= e($item['item_name']) ?></strong><span class="muted">· <?= e($item['location']) ?></span></div><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>How can you identify this item?<textarea rows="5" name="claim_description" required placeholder="Share details that were not included in the public description."><?= e($_POST['claim_description'] ?? '') ?></textarea></label><p class="muted">Do not include passwords, financial information, or sensitive identity numbers.</p><button class="button">Submit claim</button> <a href="item.php?id=<?= (int)$itemId ?>" class="button secondary">Cancel</a></form></div>
<?php require 'footer.php'; ?>
