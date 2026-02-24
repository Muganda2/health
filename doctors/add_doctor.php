<?php
require_once '../app/config/database.php';

$db = (new Database())->connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = $_POST['full_name'] ?? null;
    $email = $_POST['email'] ?? null;
    $password = $_POST['password'] ?? null;
    $specialization = $_POST['specialization'] ?? null;

    if ($full_name && $email && $password && $specialization) {

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        // Insert into users table (role_id = 2 for doctor)
        $stmt = $db->prepare("
            INSERT INTO users (role_id, full_name, email, password)
            VALUES (2, ?, ?, ?)
        ");
        $stmt->execute([$full_name, $email, $hashed_password]);

        $user_id = $db->lastInsertId();

        // Insert into doctors table
        $stmt2 = $db->prepare("
            INSERT INTO doctors (user_id, specialization)
            VALUES (?, ?)
        ");
        $stmt2->execute([$user_id, $specialization]);

        echo "<div class='alert alert-success'>Doctor added successfully!</div>";

    } else {
        echo "<div class='alert alert-danger'>All fields are required.</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Doctor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <h3>Add New Doctor</h3>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Specialization</label>
            <input type="text" name="specialization" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary">Add Doctor</button>
    </form>
</div>

</body>
</html>
