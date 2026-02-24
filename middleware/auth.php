<?php
session_start();

$timeout = 1800;

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if (time() - $_SESSION['LAST_ACTIVITY'] > $timeout) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

$_SESSION['LAST_ACTIVITY'] = time();
?>
