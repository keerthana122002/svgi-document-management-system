<?php
// public/upload_form.php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';
ensure_logged_in();
$user = current_user($pdo);
$institution_id = $user['institution_id'];
$stmt = $pdo->prepare('SELECT * FROM directories WHERE institution_id = ? ORDER BY created_at DESC');
$stmt->execute([$institution_id]);
$dirs = $stmt->fetchAll();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Upload</title><link rel="stylesheet" href="css/style.css"></head><body>
<header class="topbar"><a href="dashboard.php">&larr; Back</a></header>
<main style="max-width:700px;margin:30px auto;padding:20px;">
<form action="upload.php" method="post" enctype="multipart/form-data">
  <label>Directory</label>
  <select name="directory_id"><option value="">-- No folder --</option><?php foreach($dirs as $d): ?><option value="<?=htmlspecialchars($d['id'])?>"><?=htmlspecialchars($d['name'])?></option><?php endforeach;?></select>
  <div style="margin-top:12px"><input type="file" name="file" required></div>
  <input type="hidden" name="institution_id" value="<?=htmlspecialchars($institution_id)?>">
  <div style="margin-top:12px"><button type="submit" class="btn green">Upload</button></div>
</form>
</main>
</body></html>
