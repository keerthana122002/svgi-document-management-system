<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$doc_id = $_POST['doc_id'];
$days = intval($_POST['expire_days']);
$password = $_POST['password'];

// Expiry date
if ($days > 0)
    $expires_at = date('Y-m-d H:i:s', time() + ($days * 86400));
else
    $expires_at = null;

if ($password)
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
else
    $password_hash = null;

$stmt = $pdo->prepare("
    UPDATE shared_links 
    SET expires_at = ?, password_hash = ? 
    WHERE document_id = ?
");
$stmt->execute([$expires_at, $password_hash, $doc_id]);

header("Location: share.php?id=" . $doc_id);
exit;
