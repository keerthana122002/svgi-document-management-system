<?php
// public/authenticate.php
session_start();
require_once __DIR__ . '/../includes/db.php';

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? 'institution_admin';
$institution_id = $_POST['institution_id'] ?? null;

$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user) {
    $_SESSION['error'] = 'Invalid credentials';
    header('Location: index.php');
    exit;
}
if ($role === 'institution_admin' && !$user['institution_id']) {
    $_SESSION['error'] = 'This user is not linked to an institution';
    header('Location: index.php');
    exit;
}
if (!password_verify($password, $user['password'])) {
    $_SESSION['error'] = 'Invalid credentials';
    header('Location: index.php');
    exit;
}
if (!empty($institution_id) && $user['institution_id'] != $institution_id && $user['role'] === 'institution_admin') {
    $_SESSION['error'] = 'Selected institution does not match your account';
    header('Location: index.php');
    exit;
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['role'] = $user['role'];
$_SESSION['institution_id'] = $user['institution_id'];

header('Location: dashboard.php');
exit;
