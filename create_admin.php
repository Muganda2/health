<?php
require_once __DIR__ . '/app/config/database.php';


$db = (new Database())->connect();

$password = password_hash("admin123", PASSWORD_BCRYPT);

$stmt = $db->prepare("INSERT INTO users (role_id, full_name, email, password)
VALUES (1, 'System Admin', 'admin@hospital.com', :password)");

$stmt->bindParam(":password", $password);
$stmt->execute();

echo "Admin created successfully!";
?>
