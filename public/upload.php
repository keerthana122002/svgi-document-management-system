<?php
// public/upload.php
session_start();
require_once __DIR__ . '/../includes/db.php';
if (!isset($_SESSION['user_id'])) { header('Location:index.php'); exit; }

$user_id = $_SESSION['user_id'];
$institution_id = $_SESSION['institution_id'];
$directory_id = isset($_POST['directory_id']) && $_POST['directory_id'] !== '' ? intval($_POST['directory_id']) : null;

if (!$institution_id) die('No institution selected');

if (!isset($_FILES['file'])) { header('Location: dashboard.php?error=nofile'); exit; }

$f = $_FILES['file'];
if ($f['error'] !== UPLOAD_ERR_OK) { header('Location: dashboard.php?error=uploaderr'); exit; }

$orig = basename($f['name']);
$ext = pathinfo($orig, PATHINFO_EXTENSION);
$random = bin2hex(random_bytes(6));
$on_disk = time().'_'.$random.($ext ? '.'.$ext : '');

// storage path
$base = __DIR__ . '/../storage/institutions';
if (!is_dir($base)) mkdir($base,0755,true);

$instDir = $base . '/' . $institution_id;
if (!is_dir($instDir)) mkdir($instDir,0755,true);

$targetDir = $instDir;
if ($directory_id) {
    // get directory name
    $stmt = $pdo->prepare('SELECT name FROM directories WHERE id = ? AND institution_id = ?');
    $stmt->execute([$directory_id, $institution_id]);
    $d = $stmt->fetch();
    if ($d) {
        $folderNameSafe = $d['name'];
        $targetDir = $instDir . '/' . $folderNameSafe;
        if (!is_dir($targetDir)) mkdir($targetDir,0755,true);
    } else {
        // directory not found -> treat as root
        $directory_id = null;
    }
}

$targetPath = $targetDir . '/' . $on_disk;
if (!move_uploaded_file($f['tmp_name'], $targetPath)) { header('Location: dashboard.php?error=movefail'); exit; }

// Insert into documents table (ensure column names match schema)
$stmt = $pdo->prepare('INSERT INTO documents (institution_id, directory_id, filename_orig, filename_on_disk, uploaded_by) VALUES (?,?,?,?,?)');
$stmt->execute([$institution_id, $directory_id, $orig, $on_disk, $user_id]);

header('Location: dashboard.php');
exit;
