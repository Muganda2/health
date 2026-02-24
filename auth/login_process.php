<?php
session_start();
require_once __DIR__ . '/../app/config/database.php';

// CSRF validation
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("CSRF validation failed.");
}

$db = (new Database())->connect();

// Sanitize input
$email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
$password = $_POST['password'];

// Fetch user
$stmt = $db->prepare("
    SELECT users.*, roles.role_name 
    FROM users
    JOIN roles ON users.role_id = roles.id
    WHERE email = :email AND status = 'active'
");
$stmt->bindParam(":email", $email);
$stmt->execute();

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role_name'];
    $_SESSION['LAST_ACTIVITY'] = time();

    header("Location: ../dashboard/index.php");
    exit();
} else {
    die("Invalid credentials.");
}
?>
