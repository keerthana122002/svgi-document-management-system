<?php
// public/delete.php
session_start();
require_once __DIR__ . '/../includes/db.php';
if (!isset($_SESSION['user_id'])) { header('Location:index.php'); exit; }
$id = $_POST['id'] ?? null;
if (!$id) { header('Location: dashboard.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ?');
$stmt->execute([$id]);
$d = $stmt->fetch();
if (!$d) { header('Location: dashboard.php'); exit; }
$user_role = $_SESSION['role'];
$user_inst = $_SESSION['institution_id'];
if ($user_role === 'institution_admin' && $user_inst != $d['institution_id']) { die('Access denied'); }
$base = __DIR__ . '/../storage/institutions';
$instDir = $base . '/' . $d['institution_id'];
$path = null;
if (is_dir($instDir)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($instDir, RecursiveDirectoryIterator::SKIP_DOTS));
    foreach($it as $f) {
        if ($f->isFile() && $f->getFilename() === $d['filename_on_disk']) { $path = $f->getPathname(); break; }
    }
}
if ($path && file_exists($path)) unlink($path);
$stmt = $pdo->prepare('DELETE FROM documents WHERE id = ?');
$stmt->execute([$id]);
header('Location: dashboard.php');
exit;
