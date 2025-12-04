<?php
// public/create_directory.php
session_start();
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'error'=>'Not logged in']); exit; }
$user_id = $_SESSION['user_id'];
$institution_id = $_SESSION['institution_id'];
if (!$institution_id) { echo json_encode(['success'=>false,'error'=>'No institution selected']); exit; }

$name = trim($_POST['name'] ?? '');
if ($name === '') { echo json_encode(['success'=>false,'error'=>'Folder name required']); exit; }

// sanitize folder name to be filesystem-safe but keep readable
$folderNameSafe = preg_replace('/[^a-zA-Z0-9_\\- ]/','_', $name);

// insert into DB
$stmt = $pdo->prepare('INSERT INTO directories (institution_id, name, created_by) VALUES (?,?,?)');
$stmt->execute([$institution_id, $folderNameSafe, $user_id]);
$dir_id = $pdo->lastInsertId();

// create folder on disk (institution folder then subfolder)
$base = __DIR__ . '/../storage/institutions';
if (!is_dir($base)) mkdir($base,0755,true);
$instDir = $base . '/' . $institution_id;
if (!is_dir($instDir)) mkdir($instDir,0755,true);

$fullPath = $instDir . '/' . $folderNameSafe;
if (!is_dir($fullPath)) mkdir($fullPath,0755,true);

echo json_encode(['success'=>true,'dir_id'=>$dir_id,'name'=>$folderNameSafe]);
