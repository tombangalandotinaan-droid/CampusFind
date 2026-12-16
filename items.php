<?php
require_once 'config.php'; $user = require_login();
$q = trim($_GET['q'] ?? ''); $type = $_GET['type'] ?? ''; $category = $_GET['category'] ?? ''; $status = $_GET['status'] ?? 'active';
$where = []; $params = [];
if ($q !== '') { $where[] = '(i.item_name LIKE ? OR i.description LIKE ? OR i.location LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if (in_array($type, ['lost','found'], true)) { $where[] = 'i.item_type = ?'; $params[] = $type; }
if (ctype_digit((string)$category) && $category !== '') { $where[] = 'i.category_id = ?'; $params[] = (int)$category; }
if ($status === 'active') $where[] = "i.status IN ('open','pending_claim')";
$sql = 'SELECT i.*, c.category_name, u.name AS reporter FROM items i LEFT JOIN categories c USING(category_id) JOIN users u USING(user_id)' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY i.created_at DESC LIMIT 100';
$stmt = db()->prepare($sql); $stmt->execute($params); $recent = $stmt->fetchAll(); $categories = db()->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
$pageTitle = 'Browse items'; require 'header.php';
?>
<div class="page-heading"><p class="eyebrow">CAMPUS LOST AND FOUND</p><h1>Browse items</h1><p class="muted">Search recent reports from the Foundation University community.</p></div>
<form class="filter-bar" method="get"><input name="q" value="<?= e($q) ?>" placeholder="Search item, details, or location"><select name="type"><option value="">All reports</option><option value="lost" <?= $type==='lost'?'selected':'' ?>>Lost</option><option value="found" <?= $type==='found'?'selected':'' ?>>Found</option></select><select name="category"><option value="">All categories</option><?php foreach ($categories as $c): ?><option value="<?= $c['category_id'] ?>" <?= (string)$c['category_id']===$category?'selected':'' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select><select name="status"><option value="active" <?= $status==='active'?'selected':'' ?>>Active reports</option><option value="all" <?= $status==='all'?'selected':'' ?>>All statuses</option></select><button class="button">Search</button></form>
<?php require 'item_cards.php'; ?>
<?php require 'footer.php'; ?>
