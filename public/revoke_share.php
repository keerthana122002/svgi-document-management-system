<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$doc_id = $_GET['id'];

$stmt = $pdo->prepare("DELETE FROM shared_links WHERE document_id = ?");
$stmt->execute([$doc_id]);

header("Location: share.php?id=" . $doc_id);
exit;
