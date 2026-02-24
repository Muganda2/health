<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();
$message = "";

// Fetch patients and doctors
$patients = $db->query("SELECT patient_id, full_name FROM patients ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$doctors = $db->query("SELECT d.doctor_id, u.full_name FROM doctors d JOIN users u ON d.user_id=u.id ORDER BY u.full_name")->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD']==='POST') {
    $patient_id = $_POST['patient_id'] ?? '';
    $doctor_id = $_POST['doctor_id'] ?? '';
    $appointment_date = $_POST['appointment_date'] ?? '';
    $status = $_POST['status'] ?? 'Pending';

    if(empty($patient_id) || empty($doctor_id) || empty($appointment_date)) {
        $message = "<div class='alert alert-danger'>Please fill all required fields.</div>";
    } else {
        $stmt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, status) VALUES (:patient,:doctor,:date,:status)");
        $stmt->execute([
            ':patient'=>$patient_id,
            ':doctor'=>$doctor_id,
            ':date'=>$appointment_date,
            ':status'=>$status
        ]);
        $message = "<div class='alert alert-success'>Appointment added successfully!</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Appointment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h3>Add Appointment</h3>
    <?= $message ?>

    <form method="POST">
        <div class="mb-3">
            <label>Patient *</label>
            <select name="patient_id" class="form-select" required>
                <option value="">-- Select Patient --</option>
                <?php foreach($patients as $p): ?>
                    <option value="<?= $p['patient_id'] ?>"><?= htmlspecialchars($p['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Doctor *</label>
            <select name="doctor_id" class="form-select" required>
                <option value="">-- Select Doctor --</option>
                <?php foreach($doctors as $d): ?>
                    <option value="<?= $d['doctor_id'] ?>"><?= htmlspecialchars($d['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Appointment Date & Time *</label>
            <input type="datetime-local" name="appointment_date" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="Pending" selected>Pending</option>
                <option value="Confirmed">Confirmed</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Add Appointment</button>
        <a href="index.php" class="btn btn-secondary">Back</a>
    </form>
</div>

</body>
</html>
