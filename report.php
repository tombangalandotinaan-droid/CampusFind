<?php
require_once 'config.php'; $user = require_login();
$categories = db()->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll(); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['item_name'] ?? ''); $description = trim($_POST['description'] ?? ''); $location = trim($_POST['location'] ?? '');
    $type = $_POST['item_type'] ?? ''; $date = $_POST['date_lost_found'] ?? ''; $cat = $_POST['category_id'] ?? '';
    if ($name === '' || $description === '' || $location === '' || !in_array($type, ['lost','found'], true) || !$date || strtotime($date) === false || $date > date('Y-m-d')) $error = 'Fill in all required fields with valid details. The date cannot be in the future.';
    $photo = null;
    if (!$error && !empty($_FILES['photo']['name'])) {
        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK || $_FILES['photo']['size'] > 5 * 1024 * 1024) $error = 'Photo upload failed. Choose an image up to 5 MB.';
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['photo']['tmp_name']);
            $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            if (!isset($allowed[$mime])) $error = 'Use a JPG, PNG, or WebP image.';
            else {
                $dir = __DIR__ . '/uploads/items';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $file = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dir . '/' . $file)) $error = 'Could not save the uploaded photo.';
                else $photo = 'uploads/items/' . $file;
            }
        }
    }
    if (!$error) {
        $stmt = db()->prepare('INSERT INTO items (user_id, category_id, item_name, description, location, date_lost_found, photo, item_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$user['user_id'], $cat !== '' ? (int)$cat : null, $name, $description, $location, $date, $photo, $type]);
        log_activity((int)$user['user_id'], 'Reported a ' . $type . ' item: ' . $name);
        redirect('item.php?id=' . db()->lastInsertId());
    }
}
$pageTitle = 'Report an item'; require 'header.php';
?>
<div class="page-heading"><p class="eyebrow">HELP THE COMMUNITY</p><h1>Report an item</h1><p class="muted">Add enough detail to help someone recognize it. Keep unique identifying details private.</p></div>
<div class="form-card"><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><div class="form-row"><label>Report type<select name="item_type" required><option value="">Choose lost or found</option><option value="lost" <?= ($_POST['item_type'] ?? '')==='lost'?'selected':'' ?>>I lost an item</option><option value="found" <?= ($_POST['item_type'] ?? '')==='found'?'selected':'' ?>>I found an item</option></select></label><label>Category<select name="category_id"><option value="">Choose a category</option><?php foreach ($categories as $c): ?><option value="<?= $c['category_id'] ?>"><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label></div><label>Item name<input name="item_name" maxlength="150" required value="<?= e($_POST['item_name'] ?? '') ?>" placeholder="e.g. Blue water bottle"></label><label>Description<textarea name="description" rows="4" required placeholder="Describe visible details that can help identify it."><?= e($_POST['description'] ?? '') ?></textarea></label><div class="form-row"><label>Campus location<input name="location" maxlength="180" required value="<?= e($_POST['location'] ?? '') ?>" placeholder="e.g. Library, 2nd floor"></label><label>Date lost or found<input type="date" name="date_lost_found" max="<?= date('Y-m-d') ?>" required value="<?= e($_POST['date_lost_found'] ?? date('Y-m-d')) ?>"></label></div><label>Photo <span class="muted">(optional, JPG/PNG/WebP up to 5 MB)</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><button class="button">Publish report</button> <a class="button secondary" href="dashboard.php">Cancel</a></form></div>
<?php require 'footer.php'; ?>
