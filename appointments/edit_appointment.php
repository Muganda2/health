<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();
$message = "";

// Get appointment ID
$appointment_id = $_GET['id'] ?? null;
if(!$appointment_id) {
    die("Invalid appointment ID");
}

// Fetch appointment details
$stmt = $db->prepare("SELECT * FROM appointments WHERE appointment_id = :id");
$stmt->execute([':id'=>$appointment_id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$appointment) die("Appointment not found");

// Fetch patients and doctors
$patients = $db->query("SELECT patient_id, full_name FROM patients ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$doctors = $db->query("SELECT d.doctor_id, u.full_name FROM doctors d JOIN users u ON d.user_id=u.id ORDER BY u.full_name")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if($_SERVER['REQUEST_METHOD']==='POST') {
    $patient_id = $_POST['patient_id'] ?? '';
    $doctor_id = $_POST['doctor_id'] ?? '';
    $appointment_date = $_POST['appointment_date'] ?? '';
    $status = $_POST['status'] ?? 'Pending';

    if(empty($patient_id) || empty($doctor_id) || empty($appointment_date)) {
        $message = "<div class='alert alert-danger'>Please fill all required fields.</div>";
    } else {
        $stmt = $db->prepare("
            UPDATE appointments 
            SET patient_id=:patient, doctor_id=:doctor, appointment_date=:date, status=:status 
            WHERE appointment_id=:id
        ");
        $stmt->execute([
            ':patient'=>$patient_id,
            ':doctor'=>$doctor_id,
            ':date'=>$appointment_date,
            ':status'=>$status,
            ':id'=>$appointment_id
        ]);
        $message = "<div class='alert alert-success'>Appointment updated successfully!</div>";

        // Refresh the appointment data
        $stmt = $db->prepare("SELECT * FROM appointments WHERE appointment_id = :id");
        $stmt->execute([':id'=>$appointment_id]);
        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Appointment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h3>Edit Appointment</h3>
    <?= $message ?>

    <form method="POST">
        <div class="mb-3">
            <label>Patient *</label>
            <select name="patient_id" class="form-select" required>
                <option value="">-- Select Patient --</option>
                <?php foreach($patients as $p): ?>
                    <option value="<?= $p['patient_id'] ?>" <?= ($p['patient_id']==$appointment['patient_id'])?'selected':'' ?>>
                        <?= htmlspecialchars($p['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Doctor *</label>
            <select name="doctor_id" class="form-select" required>
                <option value="">-- Select Doctor --</option>
                <?php foreach($doctors as $d): ?>
                    <option value="<?= $d['doctor_id'] ?>" <?= ($d['doctor_id']==$appointment['doctor_id'])?'selected':'' ?>>
                        <?= htmlspecialchars($d['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Appointment Date & Time *</label>
            <input type="datetime-local" name="appointment_date" class="form-control" 
                   value="<?= date('Y-m-d\TH:i', strtotime($appointment['appointment_date'])) ?>" required>
        </div>

        <div class="mb-3">
            <label>Status</label>
            <select name="status" class="form-select">
                <?php
                $statuses = ['Pending','Confirmed','Completed','Cancelled'];
                foreach($statuses as $s) {
                    $selected = ($s==$appointment['status'])?'selected':'';
                    echo "<option value='$s' $selected>$s</option>";
                }
                ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Update Appointment</button>
        <a href="index.php" class="btn btn-secondary">Back</a>
    </form>
</div>

</body>
</html>
