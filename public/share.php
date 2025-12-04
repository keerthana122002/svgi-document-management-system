<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    die('Unauthorized');
}

$doc_id = $_GET['id'] ?? null;

// Fetch document
$stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute([$doc_id]);
$doc = $stmt->fetch();

if (!$doc) {
    die("Document not found");
}

// Check permission
if ($_SESSION['role'] === 'institution_admin' &&
    $_SESSION['institution_id'] != $doc['institution_id']) {
    die("Access denied");
}

// Check existing share link
$stmt = $pdo->prepare("SELECT * FROM shared_links WHERE document_id = ?");
$stmt->execute([$doc_id]);
$existing = $stmt->fetch();

// Generate new link if none exists
if (!$existing) {
    $token = bin2hex(random_bytes(20));
    $stmt = $pdo->prepare("INSERT INTO shared_links (document_id, token) VALUES (?,?)");
    $stmt->execute([$doc_id, $token]);

    $stmt = $pdo->prepare("SELECT * FROM shared_links WHERE document_id = ?");
    $stmt->execute([$doc_id]);
    $existing = $stmt->fetch();
}

$token = $existing['token'];

$share_link =
    $_SERVER['REQUEST_SCHEME'] . '://' .
    $_SERVER['HTTP_HOST'] .
    dirname($_SERVER['REQUEST_URI']) .
    "/shared.php?token=" . $token;

?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Share Document</title>
<link rel="stylesheet" href="css/style.css">
<style>
.box {background:#fff;padding:20px;border-radius:10px;border:1px solid #e5e7eb;max-width:700px;margin:30px auto;}
input[type=text], input[type=number], input[type=password] {width:100%;padding:10px;border-radius:8px;border:1px solid #d1d5db;}
button {padding:10px 18px;border:none;border-radius:8px;cursor:pointer;font-weight:600;}
.btn-green {background:#0b7a4d;color:white;}
.btn-blue {background:#103d85;color:white;}
.btn-red {background:#d32f2f;color:white;}
</style>
</head>
<body>

<div class="box">
<h2>Share Document</h2>
<p><b><?=htmlspecialchars($doc['filename_orig'])?></b></p>

<label>Active share link</label>
<input id="shareLink" type="text" readonly value="<?=$share_link?>" />
<br><br>

<button class="btn-green" onclick="window.open('shared.php?token=<?=$token?>')">View</button>
<button class="btn-blue" onclick="copyLink()">Copy</button>
<a href="dashboard.php"><button class="btn-blue">Back</button></a>
<button class="btn-red" onclick="revokeLink()">Revoke</button>

<hr>

<form method="post" action="update_share.php">
    <input type="hidden" name="doc_id" value="<?=$doc_id?>">

    <label>Expires in (days):</label>
    <input type="number" name="expire_days" value="0">

    <label>Optional password:</label>
    <input type="password" name="password" placeholder="Leave empty for no password">

    <br><br>
    <button type="submit" class="btn-green">Update Link</button>
</form>

</div>

<script>
function copyLink() {
    var copyText = document.getElementById("shareLink");
    copyText.select();
    document.execCommand("copy");
    alert("Link copied!");
}

function revokeLink() {
    if (confirm("Revoke this share link?")) {
        window.location = "revoke_share.php?id=<?=$doc_id?>";
    }
}
</script>

</body>
</html>
