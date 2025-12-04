<?php
// public/dashboard.php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';
ensure_logged_in();

$user = current_user($pdo);
$role = $user['role'];
$institution_id = $user['institution_id'];
// If Management Admin → Load Management Dashboard
if ($role === 'management' || $role === 'management_admin') {

    // Fetch all institutions for filter buttons
    $instStmt = $pdo->query("SELECT id, code FROM institutions ORDER BY code");
    $allInstitutions = $instStmt->fetchAll(PDO::FETCH_ASSOC);

    // Selected institution filter
    $filter = isset($_GET['inst']) ? intval($_GET['inst']) : 0;

    // Count total documents
    if ($filter > 0) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE institution_id = ?");
        $stmt->execute([$filter]);
    } else {
        $stmt = $pdo->query("SELECT COUNT(*) FROM documents");
    }
    $totalDocs = $stmt->fetchColumn();

    // Fetch documents for table
    if ($filter > 0) {
        $docs = $pdo->prepare("
            SELECT d.*, i.name AS inst_name, u.name AS uploader
            FROM documents d
            LEFT JOIN institutions i ON d.institution_id = i.id
            LEFT JOIN users u ON d.uploaded_by = u.id
            WHERE d.institution_id = ?
            ORDER BY d.uploaded_at DESC
        ");
        $docs->execute([$filter]);
    } else {
        $docs = $pdo->query("
            SELECT d.*, i.name AS inst_name, u.name AS uploader
            FROM documents d
            LEFT JOIN institutions i ON d.institution_id = i.id
            LEFT JOIN users u ON d.uploaded_by = u.id
            ORDER BY d.uploaded_at DESC
        ");
    }

    $documents = $docs->fetchAll(PDO::FETCH_ASSOC);

   if ($role === 'management' || $role === 'management_admin') {
    include "dashboard_management_view.php";
    exit;
}

}

if ($institution_id) {
    $stmt = $pdo->prepare('SELECT * FROM institutions WHERE id = ?');
    $stmt->execute([$institution_id]);
    $inst = $stmt->fetch();
} else {
    $inst = null;
}

// Fetch directories for current institution
$dirs = [];
if ($institution_id) {
    $stmt = $pdo->prepare('SELECT * FROM directories WHERE institution_id = ? ORDER BY created_at DESC');
    $stmt->execute([$institution_id]);
    $dirs = $stmt->fetchAll();
}

// Count documents for header
if ($institution_id) {
    $stmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM documents WHERE institution_id = ?');
    $stmt->execute([$institution_id]);
    $cntRow = $stmt->fetch();
    $totalDocs = $cntRow ? intval($cntRow['cnt']) : 0;
} else {
    $totalDocs = 0;
}

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Dashboard</title>
  <link rel="stylesheet" href="css/style.css">
  <?php
/********************************************************************
  SUPER ADMIN DASHBOARD (NEW UI)
*********************************************************************/
if ($role === 'super_admin'):
    
    // Fetch all documents
    $stmt = $pdo->query("
        SELECT d.*, i.name AS inst_name, u.name AS uploader
        FROM documents d
        LEFT JOIN institutions i ON d.institution_id = i.id
        LEFT JOIN users u ON d.uploaded_by = u.id
        ORDER BY d.uploaded_at DESC
    ");
    $allDocs = $stmt->fetchAll();

    // Count total docs
    $stmt2 = $pdo->query("SELECT COUNT(*) AS cnt FROM documents");
    $totalDocs = $stmt2->fetch()['cnt'];
?>

<header class="topbar">
    <div class="left">
        <img src="assets/logo.png" style="height:40px;">
        <span class="title">Dashboard</span>
        <span class="muted">— Super Admin</span>
    </div>

    <div class="right">
        
        <a href="logout.php" class="btn">Logout</a>
    </div>
</header>

<main class="container">

    <section class="summary-cards">
        <div class="card">Total Documents <strong><?= $totalDocs ?></strong></div>
        <div class="card">Your role <strong>super_admin</strong></div>
        <div class="card">
            System Controls <br>
            <a href="manage_users.php">Users</a> • 
            <a href="manage_institutions.php">Institutions</a>
        </div>
    </section>

    <form method="get" action="dashboard.php">
        <input 
            type="text" 
            name="search" 
            placeholder="Search by document code or filename" 
            class="search-box">
        <button class="btn green">Search</button>
        <a href="dashboard.php" class="btn">Clear</a>
    </form>

    <h2>Documents (<?= count($allDocs) ?>)</h2>

    <table class="doc-table">
        <thead>
            <tr>
                <th>Doc Code</th>
                <th>Filename</th>
                <th>Institution</th>
                <th>Uploaded By</th>
                <th>Uploaded At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>

        <?php foreach ($allDocs as $d): ?>
            <tr>
                <td><?= "DOC-" . str_pad($d['id'],6,'0',STR_PAD_LEFT) ?></td>
                <td><?= htmlspecialchars($d['filename_orig']) ?></td>
                <td><?= htmlspecialchars($d['inst_name']) ?></td>
                <td><?= htmlspecialchars($d['uploader']) ?></td>
                <td><?= $d['uploaded_at'] ?></td>
                <td>
                    <a href="view.php?id=<?= $d['id'] ?>" target="_blank">View</a> |
                    <a href="view.php?id=<?= $d['id'] ?>&print=1" target="_blank">Print</a> |
                    <a href="share.php?id=<?= $d['id'] ?>">Share</a> |
                    <form action="delete.php" method="post" style="display:inline">
                        <input type="hidden" name="id" value="<?= $d['id'] ?>">
                        <button class="btn red">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>

        </tbody>
    </table>

</main>

</body>
</html>

<?php exit; endif; ?>
  <style>
    .dir-row { background:#fff;border-radius:8px;padding:12px;margin-bottom:12px;border:1px solid #e6eef2; }
    .dir-actions { float:right; }
    .dir-name { font-weight:700; font-size:18px; }
    .files-list{ margin-top:10px; padding-left:0; list-style:none; }
    .files-list li { padding:8px 10px; border-top:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center;}
    .small-link{ font-size:14px; color:#0b5; text-decoration:underline; margin-left:8px }
    .inline-upload{ display:inline-block; margin-left:10px; }
    /* hide the old top upload button area by not using it */
  </style>
</head>
<body>
  <header class="topbar">
    <div class="left">
      <img src="assets/logo.png" style="height:40px; vertical-align:middle"> <span class="title">Dashboard</span>
      <?php if($inst): ?><span class="muted"> — <?=htmlspecialchars($inst['name'])?></span><?php endif; ?>
    </div>
    <div class="right">
      <a class="btn" href="logout.php">Logout</a>
    </div>
  </header>

  <main class="container">
    <section class="summary-cards">
      <div class="card">Total Documents <strong><?= $totalDocs ?></strong></div>
      <div class="card">Your role <strong><?=htmlspecialchars($role)?></strong></div>
      <div class="card">Institution <strong><?= $inst ? htmlspecialchars($inst['name']) : 'All' ?></strong></div>
    </section>

    <!-- Create Directory button -->
    <section style="margin-bottom:18px;">
      <button id="createDirBtn" class="btn">Create Directory</button>
      <!-- Root upload (no folder) - optional small form -->
      <form id="rootUploadForm" action="upload.php" method="post" enctype="multipart/form-data" style="display:inline-block;margin-left:16px;">
        <input type="hidden" name="directory_id" value="">
        <input type="file" name="file" style="display:inline-block">
        <button type="submit" class="btn green">Upload (Root)</button>
      </form>
    </section>

    <!-- Directories area -->
    <section id="directoriesArea">
      <h2>Folders</h2>

      <?php if (empty($dirs)): ?>
        <div style="padding:18px;background:#fff;border-radius:8px;border:1px solid #e6eef2">No directories yet. Create one using "Create Directory".</div>
      <?php endif; ?>

      <?php foreach($dirs as $d): ?>
        <div class="dir-row" id="dir-<?=intval($d['id'])?>">
          <div>
            <span class="dir-name"><?=htmlspecialchars($d['name'])?></span>
            <div style="color:#64748b;font-size:13px;margin-top:6px">Created at <?=htmlspecialchars($d['created_at'])?></div>
          </div>

          <div class="dir-actions">
  

  <!-- Inline upload: KEEP everything inside this form -->
  <form action="upload.php" method="post" enctype="multipart/form-data" style="display:inline-block; margin-bottom:10px;">
      <input type="hidden" name="directory_id" value="<?=intval($d['id'])?>">

      <!-- File input must be visible + clickable -->
      <input type="file" name="file" required class="file-input" style="display:inline-block; margin-right:10px;">

      <button type="submit" class="btn green">Upload</button>
  </form>

  <!-- FIX: buttons must be on new line -->
  <div style="margin-top:5px;">
      <button onclick="toggleFiles(<?=intval($d['id'])?>)" class="btn">View files</button>

      <button onclick="if(confirm('Delete this directory and all files inside?')) 
          location.href='delete_directory.php?id=<?=intval($d['id'])?>';"
          class="btn" style="background:#d32f2f;color:#fff;">
          Delete Directory
      </button>
  </div>

</div>

          <div style="clear:both"></div>

          <!-- Hidden files list; populated from DB server-side -->
          <ul class="files-list" id="files-for-<?=intval($d['id'])?>" style="display:none;">
            <?php
                $stmtf = $pdo->prepare('SELECT d.*, u.name as uploader FROM documents d LEFT JOIN users u ON d.uploaded_by=u.id WHERE d.directory_id = ? ORDER BY d.uploaded_at DESC');
                $stmtf->execute([$d['id']]);
                $files = $stmtf->fetchAll();
            ?>
            <?php if (empty($files)): ?>
              <li style="color:#6b7280">No files in this folder yet.</li>
            <?php else: ?>
              <?php foreach($files as $f): ?>
                <li>
                  <div style="flex:1;">
                    <strong><?=htmlspecialchars($f['filename_orig'])?></strong>
                    <div style="color:#64748b;font-size:13px">Uploaded by <?=$f['uploader'] ?? 'Unknown'?> — <?=$f['uploaded_at']?></div>
                  </div>
                  <div style="white-space:nowrap">
                    <a href="view.php?id=<?=$f['id']?>" target="_blank">View</a> |
                    <a href="view.php?id=<?=$f['id']?>&print=1" target="_blank">Print</a> |
                    <a href="share.php?id=<?=$f['id']?>">Share</a> |
                    <form method="post" action="delete.php" style="display:inline">
                      <input type="hidden" name="id" value="<?=$f['id']?>">
                      <button type="submit" class="btn" style="background:#d32f2f;color:#fff;border:none">Delete</button>
                    </form>
                  </div>
                </li>
              <?php endforeach; ?>
            <?php endif; ?>
          </ul>
        </div>
      <?php endforeach; ?>

    </section>

    <!-- Files not in any folder (root) -->
    <section style="margin-top:26px">
      <h2>Files (Root / No folder)</h2>
      <?php
        $stmtRoot = $pdo->prepare('SELECT d.*, u.name as uploader FROM documents d LEFT JOIN users u ON d.uploaded_by=u.id WHERE d.institution_id = ? AND (d.directory_id IS NULL OR d.directory_id = 0) ORDER BY d.uploaded_at DESC');
        $stmtRoot->execute([$institution_id]);
        $rootFiles = $stmtRoot->fetchAll();
      ?>
      <?php if (empty($rootFiles)): ?>
        <div style="padding:12px;background:#fff;border-radius:8px;border:1px solid #e6eef2">No files in root.</div>
      <?php else: ?>
        <table class="doc-table" style="margin-top:12px">
          <thead><tr><th>Doc Code</th><th>Filename</th><th>Uploaded By</th><th>Uploaded At</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach($rootFiles as $rf): ?>
              <tr>
                <td><?=htmlspecialchars('DOC-'.str_pad($rf['id'],6,'0',STR_PAD_LEFT))?></td>
                <td><?=htmlspecialchars($rf['filename_orig'])?></td>
                <td><?=htmlspecialchars($rf['uploader'] ?? '')?></td>
                <td><?=htmlspecialchars($rf['uploaded_at'])?></td>
                <td>
                  <a href="view.php?id=<?=$rf['id']?>" target="_blank">View</a> |
                  <a href="view.php?id=<?=$rf['id']?>&print=1" target="_blank">Print</a> |
                  <a href="share.php?id=<?=$rf['id']?>">Share</a> |
                  <form method="post" action="delete.php" style="display:inline">
                    <input type="hidden" name="id" value="<?=$rf['id']?>">
                    <button type="submit" class="btn" style="background:#d32f2f;color:#fff;border:none">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

  </main>

<script>
document.getElementById('createDirBtn').addEventListener('click', function(){
  var name = prompt('Enter folder name');
  if (!name) return;
  var xhr = new XMLHttpRequest();
  xhr.open('POST','create_directory.php');
  xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
  xhr.onload = function(){ if (xhr.status===200){ var r=JSON.parse(xhr.responseText); if(r.success) location.reload(); else alert('Error: '+r.error)} };
  xhr.send('name='+encodeURIComponent(name));
});

function toggleFiles(dirId){
  var el = document.getElementById('files-for-'+dirId);
  if (!el) return;
  if (el.style.display === 'none' || el.style.display === '') el.style.display = 'block';
  else el.style.display = 'none';
}
</script>

</body>
</html>
