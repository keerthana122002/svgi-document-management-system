<?php
// public/index.php
session_start();
require_once __DIR__ . '/../includes/db.php';
$stmt = $pdo->query('SELECT id, code, name FROM institutions ORDER BY code');
$insts = $stmt->fetchAll();
$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Sri Venkateshwaraa DMS</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="bg"></div>
  <div class="card-main">
    <div class="left">
      <img src="assets/logo.png" alt="logo" class="logo">
      <h1>Sri Venkateshwaraa DMS</h1>
      <p class="subtitle">Central Document Management — Group of Institutions</p>
      <p class="tagline">One platform — all institutions</p>
      <p class="small">Securely upload, share and manage institutional documents across campuses with role-based dashboards, password-protected shares and print-with-footer support.</p>
    </div>
    <div class="right">
      <div class="login-card">
        <h3>Quick Login</h3>
        <?php if($error): ?><div class="error"><?=htmlspecialchars($error)?></div><?php endif; ?>
        <div class="roles">
          <button class="role-btn" data-role="super_admin">Super Admin</button>
          <button class="role-btn" data-role="management">Management</button>
        </div>
        <form id="loginForm" method="post" action="authenticate.php">
          <input type="hidden" name="role" id="roleInput" value="institution_admin">
          <label for="institution">Select Institution</label>
          <select name="institution_id" id="institution">
            <option value="">-- Select Institution --</option>
            <?php foreach($insts as $i): ?>
              <option value="<?=htmlspecialchars($i['id'])?>"><?=htmlspecialchars($i['code'])?></option>
            <?php endforeach; ?>
          </select>
          <div class="form-row">
             <label>Email</label>
             <input name="email" id="email" placeholder="admin@institution.com" required>
          </div>
          <div class="form-row">
             <label>Password</label>
             <input type="password" name="password" id="password" required>
          </div>

          <button type="submit" class="green-btn">Institution Login</button>
        </form>
        <p class="help">Need help? Contact <b>digital@srivenkateshwara.edu.in</b></p>
      </div>
    </div>
  </div>

<script src="js/main.js"></script>
</body>
</html>
