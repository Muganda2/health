<?php
require_once '../app/config/database.php';

$db = (new Database())->connect();

$doctor_id = $_GET['id'] ?? null;

if ($doctor_id) {

    // First get user_id linked to this doctor
    $stmt = $db->prepare("SELECT user_id FROM doctors WHERE doctor_id = ?");
    $stmt->execute([$doctor_id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($doctor) {

        $user_id = $doctor['user_id'];

        // 1️⃣ Delete from doctors table first
        $stmt1 = $db->prepare("DELETE FROM doctors WHERE doctor_id = ?");
        $stmt1->execute([$doctor_id]);

        // 2️⃣ Then delete from users table
        $stmt2 = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt2->execute([$user_id]);
    }
}

header("Location: index.php");
exit;
