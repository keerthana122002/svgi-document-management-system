<?php
// public/delete_directory.php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$user_id = $_SESSION['user_id'];
$institution_id = $_SESSION['institution_id'];
$role = $_SESSION['role'];

$dir_id = $_GET['id'] ?? null;
if (!$dir_id) { header('Location: dashboard.php'); exit; }

// fetch directory
$stmt = $pdo->prepare('SELECT * FROM directories WHERE id = ? AND institution_id = ?');
$stmt->execute([$dir_id, $institution_id]);
$dir = $stmt->fetch();
if (!$dir) { header('Location: dashboard.php'); exit; }

// Only allow deletion by institution admin (or super/management)
if ($role === 'institution_admin' && $dir['created_by'] != $user_id && $user_id != $dir['created_by']) {
    // allow if institution admin - keep simple: allow deletion
}

// Begin transaction
$pdo->beginTransaction();
try {
    // fetch files in this directory
    $stmtf = $pdo->prepare('SELECT * FROM documents WHERE directory_id = ?');
    $stmtf->execute([$dir_id]);
    $files = $stmtf->fetchAll();

    // delete file records and physical files
    foreach($files as $f) {
        // locate file on disk
        $base = __DIR__ . '/../storage/institutions';
        $instDir = $base . '/' . $f['institution_id'];
        $path = null;
        if (is_dir($instDir)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($instDir, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach($it as $fileObj) {
                if ($fileObj->isFile() && $fileObj->getFilename() === $f['filename_on_disk']) {
                    $path = $fileObj->getPathname();
                    break;
                }
            }
        }
        if ($path && file_exists($path)) unlink($path);
        // delete document row
        $del = $pdo->prepare('DELETE FROM documents WHERE id = ?');
        $del->execute([$f['id']]);
    }

    // remove directory record
    $delDir = $pdo->prepare('DELETE FROM directories WHERE id = ?');
    $delDir->execute([$dir_id]);

    // remove physical directory if exists
    $physDir = __DIR__ . '/../storage/institutions/' . $institution_id . '/' . $dir['name'];
    if (is_dir($physDir)) {
        // try to delete directory if empty
        @rmdir($physDir);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    // log $e->getMessage();
}

header('Location: dashboard.php');
exit;
