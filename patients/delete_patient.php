<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$id = $_POST['patient_id'];

$stmt = $db->prepare("DELETE FROM patients WHERE patient_id=:id");
$stmt->bindParam(":id", $id);
$stmt->execute();

echo "Patient deleted successfully!";
?>
