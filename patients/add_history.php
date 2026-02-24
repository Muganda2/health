<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

// Get patient list
$patients = $db->query("SELECT patient_id, full_name FROM patients ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

// Get doctor list
$doctors = $db->query("
    SELECT d.doctor_id, u.full_name 
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    ORDER BY u.full_name
")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $stmt = $db->prepare("
        INSERT INTO medical_history (patient_id, doctor_id, diagnosis, prescription, notes) 
        VALUES (:patient_id, :doctor_id, :diagnosis, :prescription, :notes)
    ");
    $stmt->execute([
        ':patient_id' => $_POST['patient_id'],
        ':doctor_id' => $_POST['doctor_id'],
        ':diagnosis' => $_POST['diagnosis'],
        ':prescription' => $_POST['prescription'],
        ':notes' => $_POST['notes']
    ]);

    echo "<div class='alert alert-success'>Medical history added successfully!</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Medical History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h3>Add Patient Medical History</h3>
    <a href="index.php" class="btn btn-secondary btn-sm mb-3">Back to Patients</a>

    <form method="POST">
        <div class="mb-3">
            <label for="patient_id" class="form-label">Patient</label>
            <select name="patient_id" id="patient_id" class="form-select" required>
                <option value="">Select Patient</option>
                <?php foreach($patients as $p): ?>
                    <option value="<?= $p['patient_id'] ?>"><?= htmlspecialchars($p['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="doctor_id" class="form-label">Doctor</label>
            <select name="doctor_id" id="doctor_id" class="form-select" required>
                <option value="">Select Doctor</option>
                <?php foreach($doctors as $d): ?>
                    <option value="<?= $d['doctor_id'] ?>"><?= htmlspecialchars($d['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="diagnosis" class="form-label">Diagnosis</label>
            <textarea name="diagnosis" id="diagnosis" class="form-control" rows="3" required></textarea>
        </div>

        <div class="mb-3">
            <label for="prescription" class="form-label">Prescription</label>
            <textarea name="prescription" id="prescription" class="form-control" rows="3"></textarea>
        </div>

        <div class="mb-3">
            <label for="notes" class="form-label">Additional Notes</label>
            <textarea name="notes" id="notes" class="form-control" rows="2"></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Add History</button>
    </form>
</div>
</body>
</html>
