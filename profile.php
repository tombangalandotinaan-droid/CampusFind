<?php
require_once 'config.php';
$user = require_login();
$stmt = db()->prepare('SELECT user_id, name, email, role, profile_photo, created_at FROM users WHERE user_id=?');
$stmt->execute([$user['user_id']]);
$profile = $stmt->fetch();
if (!$profile) redirect('logout.php');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name'] ?? '');
    $photo = $profile['profile_photo'];
    $removePhoto = isset($_POST['remove_photo']);
    $uploadedPath = null;

    if ($name === '' || mb_strlen($name) > 120) {
        $error = 'Enter a name up to 120 characters long.';
    } elseif (!$removePhoto && isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['profile_photo'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
            $error = 'Choose a profile photo up to 3 MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($extensions[$mime])) {
                $error = 'Use a JPG, PNG, or WebP photo.';
            } else {
                $directory = __DIR__ . '/uploads/profiles';
                if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                    $error = 'Could not create the profile photo folder.';
                } else {
                    $filename = bin2hex(random_bytes(18)) . '.' . $extensions[$mime];
                    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
                        $error = 'Could not save your profile photo.';
                    } else {
                        $uploadedPath = 'uploads/profiles/' . $filename;
                        $photo = $uploadedPath;
                    }
                }
            }
        }
    } elseif ($removePhoto) {
        $photo = null;
    }

    if (!$error) {
        db()->prepare('UPDATE users SET name=?, profile_photo=? WHERE user_id=?')->execute([$name, $photo, $user['user_id']]);
        if ($profile['profile_photo'] && ($removePhoto || $uploadedPath)) {
            $old = __DIR__ . '/' . $profile['profile_photo'];
            if (str_starts_with($profile['profile_photo'], 'uploads/profiles/') && is_file($old)) @unlink($old);
        }
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['profile_photo'] = $photo;
        log_activity((int)$user['user_id'], 'Updated profile');
        flash('Your profile has been updated.');
        redirect('profile.php');
    }
}

$pageTitle = 'My profile';
require 'header.php';
$displayPhoto = $profile['profile_photo'] ? $profile['profile_photo'] : null;
$initial = strtoupper(substr($profile['name'], 0, 1));
?>
<div class="page-heading"><p class="eyebrow">YOUR CAMPUS IDENTITY</p><h1>My profile</h1><p class="muted">Keep your account details up to date so your campus community knows it's you.</p></div>
<div class="profile-layout">
  <section class="profile-card">
    <div class="profile-cover"><span>✦ &nbsp;CAMPUS COMMUNITY</span><div class="cover-shape"></div></div>
    <div class="profile-summary"><div class="avatar avatar-profile"><?php if($displayPhoto): ?><img src="<?= e($displayPhoto) ?>?v=<?= (int)filemtime(__DIR__ . '/' . $displayPhoto) ?>" alt="Profile photo"><?php else: ?><?= e($initial) ?><?php endif; ?></div><div><h2><?= e($profile['name']) ?></h2><p><?= e(ucwords(str_replace('_', ' ', $profile['role']))) ?> · CampusFind member</p></div></div>
    <div class="profile-facts"><div><small>MEMBER SINCE</small><strong><?= date('F Y', strtotime($profile['created_at'])) ?></strong></div><div><small>ACCOUNT EMAIL</small><strong><?= e($profile['email']) ?></strong></div></div>
  </section>
  <section class="form-card profile-form-card"><div class="section-intro"><span class="section-icon">✎</span><div><h2>Edit your details</h2><p>Update the name and picture shown around CampusFind.</p></div></div>
    <?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="photo-picker"><div class="avatar avatar-picker" id="photoPreview"><?php if($displayPhoto): ?><img src="<?= e($displayPhoto) ?>" alt="Current profile photo"><?php else: ?><?= e($initial) ?><?php endif; ?></div><div><label class="upload-button" for="profilePhotoInput">Choose a photo</label><input class="visually-hidden" type="file" id="profilePhotoInput" name="profile_photo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WebP · maximum 3 MB</small><?php if($displayPhoto): ?><label class="remove-photo"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label><?php endif; ?></div></div>
      <label>Display name<input name="name" maxlength="120" required value="<?= e($_POST['name'] ?? $profile['name']) ?>"></label>
      <label>Email address<input value="<?= e($profile['email']) ?>" disabled><small class="field-hint">Contact a system administrator if your school email needs to change.</small></label>
      <div class="form-actions"><button class="button">Save profile <span>→</span></button><a class="button secondary" href="dashboard.php">Cancel</a></div>
    </form>
  </section>
</div>
<script>
document.getElementById('profilePhotoInput').addEventListener('change', function () {
  const file = this.files && this.files[0];
  if (!file) return;
  const preview = document.getElementById('photoPreview');
  const url = URL.createObjectURL(file);
  preview.innerHTML = '<img src="' + url + '" alt="New profile photo preview">';
});
</script>
<?php require 'footer.php'; ?>
