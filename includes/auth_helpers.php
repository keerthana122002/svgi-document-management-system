<?php
// includes/auth_helpers.php
function ensure_logged_in() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}
function current_user($pdo) {
    if (!isset($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT u.*, i.code as inst_code, i.name as inst_name FROM users u LEFT JOIN institutions i ON u.institution_id = i.id WHERE u.id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}
