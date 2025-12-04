<?php
// public/manage_users.php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';
ensure_logged_in();

$user = current_user($pdo);
if ($user['role'] !== 'super_admin') { die("Access denied."); }

// DELETE USER
if (isset($_GET['delete'])) {
    $delId = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$delId]);
    header("Location: manage_users.php?msg=User deleted");
    exit;
}

// ADD OR EDIT USER
$message = "";
$editMode = false;
$editUser = null;

if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch();
    $editMode = true;
}

// FORM SUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role  = trim($_POST['role']);
    $inst  = $_POST['institution_id'] ?: null;
    $pass  = trim($_POST['password']);

    if ($editMode) {
        // UPDATE
        if ($pass !== "") {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET name=?, email=?, role=?, institution_id=?, password=? WHERE id=?")
                ->execute([$name, $email, $role, $inst, $hashed, $editUser['id']]);
        } else {
            $pdo->prepare("UPDATE users SET name=?, email=?, role=?, institution_id=? WHERE id=?")
                ->execute([$name, $email, $role, $inst, $editUser['id']]);
        }

        header("Location: manage_users.php?msg=User updated");
        exit;

    } else {
        // INSERT
        $hashed = password_hash($pass, PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (name,email,password,role,institution_id)
                       VALUES (?,?,?,?,?)")
            ->execute([$name,$email,$hashed,$role,$inst]);

        $message = "User added successfully!";
    }
}

// Fetch users
$users = $pdo->query("
SELECT u.*, i.name AS inst_name 
FROM users u 
LEFT JOIN institutions i ON u.institution_id = i.id 
ORDER BY u.id DESC
")->fetchAll();

// Fetch institutions for dropdown
$insts = $pdo->query("SELECT * FROM institutions ORDER BY name")->fetchAll();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Manage Users</title>

<style>
body { font-family: Arial; background:#eef5f8; margin:0; }
.container { width:90%; margin:40px auto; }
.card { background:white; padding:20px; border-radius:10px; box-shadow:0 2px 4px rgba(0,0,0,0.1); margin-bottom:20px; }
h1 { font-size:26px; color:#1a3d6d; }
table { width:100%; border-collapse:collapse; margin-top:12px; }
th, td { padding:12px; border-bottom:1px solid #d9e2ec; }
th { background:#f5f8fa; }
input, select { width:100%; padding:10px; margin-bottom:12px; border-radius:6px; border:1px solid #ccc; }
button { padding:10px 18px; border:none; border-radius:6px; cursor:pointer; }
.btn-blue { background:#1a73e8; color:white; }
.btn-red { background:#d32f2f; color:white; padding:8px 12px; border-radius:6px; text-decoration:none; }
.btn-edit { background:#0a8754; color:white; padding:8px 12px; border-radius:6px; text-decoration:none; }
.btn-back { background:#607d8b; color:white; padding:8px 12px; border-radius:6px; text-decoration:none; }
.success { background:#d4edda; padding:10px; border-radius:6px; color:#155724; }
</style>

</head>
<body>
<div class="container">

<a class="btn-back" href="dashboard.php">← Back</a>
<h1>Manage Users</h1>

<?php if(isset($_GET['msg'])): ?>
<div class="success"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>
<?php if($message): ?>
<div class="success"><?= $message ?></div>
<?php endif; ?>

<!-- ADD / EDIT USER -->
<div class="card">
<h2><?= $editMode ? "Edit User" : "Add New User" ?></h2>

<form method="post">

<label>Name</label>
<input name="name" value="<?= $editMode ? htmlspecialchars($editUser['name']) : "" ?>" required>

<label>Email</label>
<input name="email" type="email" value="<?= $editMode ? htmlspecialchars($editUser['email']) : "" ?>" required>

<label>Password <?= $editMode ? "(leave blank to keep same)" : "" ?></label>
<input type="password" name="password">

<label>Role</label>
<select name="role">
    <option value="institution_admin" <?= $editMode && $editUser['role']=="institution_admin"?"selected":"" ?>>Institution Admin</option>
    <option value="management" <?= $editMode && $editUser['role']=="management"?"selected":"" ?>>Management</option>
    <option value="viewer" <?= $editMode && $editUser['role']=="viewer"?"selected":"" ?>>Viewer</option>
</select>

<label>Institution (optional)</label>
<select name="institution_id">
    <option value="">-- None --</option>
    <?php foreach($insts as $i): ?>
        <option value="<?= $i['id'] ?>" 
        <?= $editMode && $editUser['institution_id']==$i['id']?"selected":"" ?>>
            <?= htmlspecialchars($i['name']) ?>
        </option>
    <?php endforeach; ?>
</select>

<button class="btn-blue"><?= $editMode ? "Update User" : "Add User" ?></button>

</form>
</div>

<!-- USER TABLE -->
<div class="card">
<h2>All Users</h2>

<table>
<thead>
<tr>
    <th>Name</th><th>Email</th><th>Role</th><th>Institution</th><th>Actions</th>
</tr>
</thead>

<tbody>
<?php foreach($users as $u): ?>
<tr>
    <td><?= htmlspecialchars($u['name']) ?></td>
    <td><?= htmlspecialchars($u['email']) ?></td>
    <td><?= htmlspecialchars($u['role']) ?></td>
    <td><?= htmlspecialchars($u['inst_name'] ?: "—") ?></td>
    <td>
        <a class="btn-edit" href="manage_users.php?edit=<?= $u['id'] ?>">Edit</a>
        <a class="btn-red" onclick="return confirm('Delete this user?')" href="manage_users.php?delete=<?= $u['id'] ?>">Delete</a>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>

</div>
</body>
</html>
