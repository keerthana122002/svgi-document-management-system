<?php
// This file is included ONLY when role = management_admin
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Management Dashboard</title>

<style>
    body {
        font-family: Arial, sans-serif;
        background:#f1f5f9;
        margin:0;
        padding:0;
    }
    .topbar {
        background:white;
        padding:16px 28px;
        display:flex;
        justify-content:space-between;
        align-items:center;
        border-bottom:1px solid #e2e8f0;
    }
    .topbar img { height:45px; }
    .title-box { font-size:24px; font-weight:700; }
    .muted { color:#64748b; font-size:14px; }
    .btn {
        padding:8px 16px;
        background:#0f766e;
        color:white;
        border:none;
        border-radius:6px;
        cursor:pointer;
        font-size:14px;
    }
    .logout-btn {
        background:#475569;
    }

    .container {
        max-width:1280px;
        margin:24px auto;
        padding:0 20px;
    }
    .summary-row {
        display:flex;
        gap:18px;
        margin-bottom:20px;
    }
    .card {
        flex:1;
        background:white;
        padding:18px;
        border-radius:10px;
        border:1px solid #e2e8f0;
    }
    .card-title { color:#64748b; font-size:14px; }
    .card-value { font-size:20px; font-weight:700; margin-top:6px; }

    /* FILTER BUTTONS */
    .filter-strip {
        background:white;
        padding:18px;
        border-radius:10px;
        border:1px solid #e2e8f0;
        margin-bottom:20px;
    }
    .filter-title { font-weight:700; margin-bottom:10px; }
    .filter-buttons {
        display:flex;
        flex-wrap:wrap;
        gap:10px;
    }
    .filter-btn {
        padding:6px 14px;
        border-radius:6px;
        border:1px solid #0f172a;
        background:#f8fafc;
        cursor:pointer;
        font-size:14px;
    }
    .filter-btn.active {
        background:#0f172a;
        color:white;
    }

    /* SEARCH BAR */
    .search-box {
        margin-top:10px;
        display:flex;
        gap:10px;
    }
    .search-input {
        flex:1;
        padding:10px;
        border-radius:6px;
        border:1px solid #cbd5e1;
        font-size:14px;
    }
    .search-btn, .clear-btn {
        padding:10px 16px;
        border-radius:6px;
        cursor:pointer;
        border:none;
        color:white;
    }
    .search-btn { background:#0f766e; }
    .clear-btn { background:#475569; }

    /* TABLE */
    table {
        width:100%;
        border-collapse:collapse;
        background:white;
        border-radius:10px;
        overflow:hidden;
    }
    table th, table td {
        padding:14px;
        border-bottom:1px solid #e2e8f0;
        text-align:left;
        font-size:14px;
    }
    table th {
        background:#f8fafc;
        font-weight:700;
    }
    .action-link {
        color:#0f172a;
        font-weight:bold;
        margin-right:8px;
    }
    .delete-btn {
        background:#d32f2f;
        color:white;
        border:none;
        padding:6px 12px;
        border-radius:6px;
        cursor:pointer;
    }
</style>
</head>

<body>

<div class="topbar">
    <div>
        <img src="assets/logo.png">
    </div>
    <div>
       
        <button onclick="location.href='logout.php'" class="btn logout-btn">Logout</button>
    </div>
</div>

<div class="container">

    <!-- SUMMARY CARDS -->
    <div class="summary-row">
        <div class="card">
            <div class="card-title">Total Documents</div>
            <div class="card-value"><?= $totalDocs ?></div>
        </div>

        <div class="card">
            <div class="card-title">Your role</div>
            <div class="card-value">management_admin</div>
        </div>

        <div class="card">
            <div class="card-title">Management</div>
            <div class="card-value">All Institutions</div>
        </div>
    </div>

    <!-- FILTER BY INSTITUTION -->
    <div class="filter-strip">
        <div class="filter-title">Filter by Institution</div>

        <div class="filter-buttons">
            <a href="dashboard.php" class="filter-btn <?= ($filter == 0 ? 'active' : '') ?>">All Colleges (<?= $totalDocs ?>)</a>

            <?php foreach ($allInstitutions as $inst): 
                $instCountStmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE institution_id = ?");
                $instCountStmt->execute([$inst['id']]);
                $count = $instCountStmt->fetchColumn();
            ?>
                <a href="dashboard.php?inst=<?= $inst['id'] ?>"
                   class="filter-btn <?= ($filter == $inst['id'] ? 'active' : '') ?>">
                   <?= htmlspecialchars($inst['code']) ?> (<?= $count ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <!-- SEARCH -->
        <div class="search-box">
            <form method="get" style="display:flex; width:100%; gap:10px;">
                <input type="hidden" name="inst" value="<?= $filter ?>">
                <input name="search" class="search-input" placeholder="Search by document code or filename"
                       value="<?= $_GET['search'] ?? '' ?>">

                <button class="search-btn">Search</button>

                <button type="button" onclick="location.href='dashboard.php'" class="clear-btn">Clear</button>
            </form>
        </div>
    </div>

    <!-- DOCUMENT TABLE -->
    <h2>Documents (<?= count($documents) ?>)</h2>

    <table>
        <tr>
            <th>Doc Code</th>
            <th>Filename</th>
            <th>Institution</th>
            <th>Uploaded By</th>
            <th>Uploaded At</th>
            <th>Actions</th>
        </tr>

        <?php foreach ($documents as $doc): ?>
        <tr>
            <td><?= htmlspecialchars('DOC-' . str_pad($doc['id'], 6, '0', STR_PAD_LEFT)) ?></td>
            <td><?= htmlspecialchars($doc['filename_orig']) ?></td>
            <td><?= htmlspecialchars($doc['inst_name']) ?></td>
            <td><?= htmlspecialchars($doc['uploader']) ?></td>
            <td><?= htmlspecialchars($doc['uploaded_at']) ?></td>

            <td>
                <a class="action-link" href="view.php?id=<?= $doc['id'] ?>" target="_blank">View</a>
                <a class="action-link" href="view.php?id=<?= $doc['id'] ?>&print=1" target="_blank">Print</a>
                <a class="action-link" href="share.php?id=<?= $doc['id'] ?>">Share</a>

                <form method="post" action="delete.php" style="display:inline">
                    <input type="hidden" name="id" value="<?= $doc['id'] ?>">
                    <button class="delete-btn">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

</div>

</body>
</html>
