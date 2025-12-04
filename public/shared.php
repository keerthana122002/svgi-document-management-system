<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$token = $_GET['token'] ?? null;

if (!$token) die("Invalid link");

// Fetch share link
$stmt = $pdo->prepare("SELECT * FROM shared_links WHERE token = ?");
$stmt->execute([$token]);
$link = $stmt->fetch();

if (!$link) die("Invalid or revoked link");

// Check expiry
if ($link['expires_at'] && strtotime($link['expires_at']) < time()) {
    die("This link has expired.");
}

// Check password protection
if ($link['password_hash']) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        ?>
        <form method="post" style="max-width:400px;margin:50px auto;padding:20px;border:1px solid #ddd">
            <h3>Password Required</h3>
            <input type="password" name="password" placeholder="Enter password" required>
            <br><br>
            <button type="submit">Open</button>
        </form>
        <?php
        exit;
    } else {
        if (!password_verify($_POST['password'], $link['password_hash'])) {
            die("Incorrect password");
        }
    }
}

// Get document
$stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute([$link['document_id']]);
$doc = $stmt->fetch();

if (!$doc) die("File missing!");

$base = __DIR__ . '/../storage/institutions';
$instDir = $base . '/' . $doc['institution_id'];

$path = null;

// Look for file
if (is_dir($instDir)) {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $instDir, 
            RecursiveDirectoryIterator::SKIP_DOTS
        )
    );

    foreach ($it as $f) {
        if ($f->getFilename() === $doc['filename_on_disk']) {
            $path = $f->getPathname();
            break;
        }
    }
}

if (!$path) die("File not found");

$mime = mime_content_type($path);
header("Content-Type: ".$mime);
header("Content-Disposition: inline; filename=\"".$doc['filename_orig']."\"");
readfile($path);
