<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$id = $_POST['appointment_id'];

$stmt = $db->prepare("DELETE FROM appointments WHERE appointment_id=:id");
$stmt->bindParam(":id",$id);
$stmt->execute();

echo "Appointment deleted successfully!";
?>
