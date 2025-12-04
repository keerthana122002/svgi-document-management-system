<?php
// public/view.php
session_start();
require_once __DIR__ . '/../includes/db.php';

$id = $_GET['id'] ?? null;
$printMode = isset($_GET['print']);

if (!$id) die("Missing ID");

// Fetch document record
$stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc) die("File not found");

// Permission check
if ($_SESSION['role'] === 'institution_admin' &&
    $_SESSION['institution_id'] != $doc['institution_id']) {
    die("Access denied");
}

// File path
$base = __DIR__ . '/../storage/institutions';
$folder = $base . '/' . $doc['institution_id'];
$filepath = null;

if (is_dir($folder)) {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    foreach ($it as $f) {
        if ($f->getFilename() === $doc['filename_on_disk']) {
            $filepath = $f->getPathname();
            break;
        }
    }
}

if (!$filepath) die("File missing on server");

$mime = mime_content_type($filepath);

// NORMAL VIEW MODE
if (!$printMode) {
    header("Content-Type: $mime");
    header("Content-Disposition: inline; filename=\"{$doc['filename_orig']}\"");
    readfile($filepath);
    exit;
}

// PRINT MODE (this is your requirement)
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Print - <?= htmlspecialchars($doc['filename_orig']) ?></title>

<style>
body {
    margin: 0;
    padding: 0;
}

iframe {
    width: 100vw;
    height: 100vh;
    border: none;
}
</style>

</head>
<body onload="window.print()">

<iframe src="../storage/institutions/<?= $doc['institution_id'] ?>/<?= $doc['filename_on_disk'] ?>"></iframe>

</body>
</html>
