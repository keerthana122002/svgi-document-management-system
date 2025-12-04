<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';
ensure_logged_in();

$user = current_user($pdo);
if ($user['role'] !== 'super_admin') { die("Access denied."); }

// DELETE institution
if (isset($_GET['delete'])) {
    $delId = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM institutions WHERE id=?")->execute([$delId]);
    header("Location: manage_institutions.php?msg=Institution deleted");
    exit;
}

// ADD institution
$message = "";
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $code = trim($_POST['code']);
    $name = trim($_POST['name']);

    if ($code && $name) {
        $pdo->prepare("INSERT INTO institutions (code,name) VALUES (?,?)")
            ->execute([$code, $name]);
        $message = "Institution added successfully!";
    }
}

$insts = $pdo->query("SELECT * FROM institutions ORDER BY id DESC")->fetchAll();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Manage Institutions</title>

<style>
body { font-family:Arial; background:#eef5f8; margin:0; }
.container { width:90%; margin:40px auto; }
.card {
    background:white; padding:20px; border-radius:10px;
    box-shadow:0 2px 4px rgba(0,0,0,0.1); margin-bottom:20px;
}
h1 { font-size:26px; color:#1a3d6d; }
input { width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; margin-bottom:12px; }
button { padding:10px 18px; border:none; background:#1a73e8; color:white; border-radius:6px; cursor:pointer; }
table { width:100%; border-collapse:collapse; margin-top:12px; }
th, td { padding:12px; border-bottom:1px solid #d9e2ec; }
th { background:#f5f8fa; }
.btn-red { background:#d32f2f; color:white; padding:8px 12px; border-radius:6px; text-decoration:none; }
.btn-back { background:#607d8b; color:white; padding:8px 12px; border-radius:6px; text-decoration:none; }
.success { background:#d4edda; padding:10px; color:#155724; border-radius:6px; }
</style>

</head>
<body>

<div class="container">
<a href="dashboard.php" class="btn-back">← Back</a>

<h1>Manage Institutions</h1>

<?php if($message): ?><div class="success"><?= $message ?></div><?php endif; ?>
<?php if(isset($_GET['msg'])): ?><div class="success"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>

<div class="card">
<h2>Add New Institution</h2>

<form method="post">
    <label>Institution Code</label>
    <input name="code" required>

    <label>Institution Name</label>
    <input name="name" required>

    <button>Add Institution</button>
</form>
</div>

<div class="card">
<h2>All Institutions</h2>

<table>
<thead>
<tr><th>Code</th><th>Name</th><th>Actions</th></tr>
</thead>
<tbody>
<?php foreach($insts as $i): ?>
<tr>
    <td><?= htmlspecialchars($i['code']) ?></td>
    <td><?= htmlspecialchars($i['name']) ?></td>
    <td>
        <a onclick="return confirm('Delete this institution?')" 
           class="btn-red" 
           href="manage_institutions.php?delete=<?= $i['id'] ?>">
           Delete
        </a>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>

</div>

</body>
</html>
