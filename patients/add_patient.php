<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect POST values safely
    $full_name = $_POST['full_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $dob = $_POST['date_of_birth'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $blood_group = $_POST['blood_group'] ?? '';
    $allergies = $_POST['allergies'] ?? '';
    $insurance = $_POST['insurance_provider'] ?? '';

    // Validate required fields
    if (empty($full_name) || empty($gender) || empty($dob)) {
        $message = "<div class='alert alert-danger'>Please fill all required fields.</div>";
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO patients 
                (full_name, gender, date_of_birth, phone, address, blood_group, allergies, insurance_provider)
                VALUES (:full_name, :gender, :dob, :phone, :address, :blood_group, :allergies, :insurance)
            ");

            $stmt->execute([
                ':full_name' => $full_name,
                ':gender' => $gender,
                ':dob' => $dob,
                ':phone' => $phone,
                ':address' => $address,
                ':blood_group' => $blood_group,
                ':allergies' => $allergies,
                ':insurance' => $insurance
            ]);

            $message = "<div class='alert alert-success'>Patient added successfully!</div>";

        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Patient</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <h3>Add Patient</h3>

    <?= $message ?>

    <form method="POST">
        <div class="mb-3">
            <label>Full Name *</label>
            <input type="text" name="full_name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Gender *</label>
            <select name="gender" class="form-control" required>
                <option value="">--Select--</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Date of Birth *</label>
            <input type="date" name="date_of_birth" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Phone</label>
            <input type="text" name="phone" class="form-control">
        </div>

        <div class="mb-3">
            <label>Address</label>
            <textarea name="address" class="form-control"></textarea>
        </div>

        <div class="mb-3">
            <label>Blood Group</label>
            <input type="text" name="blood_group" class="form-control">
        </div>

        <div class="mb-3">
            <label>Allergies</label>
            <input type="text" name="allergies" class="form-control">
        </div>

        <div class="mb-3">
            <label>Insurance Provider</label>
            <input type="text" name="insurance_provider" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary">Add Patient</button>
        <a href="../dashboard/index.php" class="btn btn-secondary">Back to Dashboard</a>
    </form>
</div>

</body>
</html>
