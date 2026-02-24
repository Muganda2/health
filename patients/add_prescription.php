<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$patient_id = $_GET['patient_id'] ?? null;
if(!$patient_id) die("Patient ID required.");

// Fetch patient
$patientStmt = $db->prepare("SELECT * FROM patients WHERE patient_id = :pid");
$patientStmt->execute([':pid'=>$patient_id]);
$patient = $patientStmt->fetch(PDO::FETCH_ASSOC);

// Fetch doctors
$doctorsStmt = $db->query("SELECT d.doctor_id, u.full_name FROM doctors d JOIN users u ON d.user_id = u.id");
$doctors = $doctorsStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch medicines
$medicinesStmt = $db->query("SELECT * FROM medicines WHERE stock > 0");
$medicines = $medicinesStmt->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $stmt = $db->prepare("INSERT INTO prescriptions 
        (patient_id, appointment_id, doctor_id, medicine_id, dosage, quantity, instructions, notes, status)
        VALUES (:pid, :appid, :did, :mid, :dosage, :qty, :instructions, :notes, 'pending')"
    );

    $stmt->execute([
        ':pid'=>$patient_id,
        ':appid'=>$_POST['appointment_id'] ?: null,
        ':did'=>$_POST['doctor_id'],
        ':mid'=>$_POST['medicine_id'],
        ':dosage'=>$_POST['dosage'],
        ':qty'=>$_POST['quantity'],
        ':instructions'=>$_POST['instructions'],
        ':notes'=>$_POST['notes']
    ]);

    header("Location: view_prescriptions.php?patient_id=$patient_id");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Prescription</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h3>Add Prescription for <?= htmlspecialchars($patient['full_name']) ?></h3>
    <form method="POST" class="mt-3">
        <div class="mb-3">
            <label>Doctor</label>
            <select name="doctor_id" class="form-control" required>
                <option value="">Select Doctor</option>
                <?php foreach($doctors as $doc): ?>
                    <option value="<?= $doc['doctor_id'] ?>"><?= htmlspecialchars($doc['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Medicine</label>
            <select name="medicine_id" class="form-control" required>
                <option value="">Select Medicine</option>
                <?php foreach($medicines as $med): ?>
                    <option value="<?= $med['medicine_id'] ?>"><?= htmlspecialchars($med['name']) ?> (Stock: <?= $med['stock'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Dosage</label>
            <input type="text" name="dosage" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Quantity</label>
            <input type="number" name="quantity" class="form-control" min="1" value="1" required>
        </div>
        <div class="mb-3">
            <label>Instructions</label>
            <textarea name="instructions" class="form-control"></textarea>
        </div>
        <div class="mb-3">
            <label>Notes</label>
            <textarea name="notes" class="form-control"></textarea>
        </div>
        <button type="submit" class="btn btn-success">Save Prescription</button>
        <a href="view_prescriptions.php?patient_id=<?= $patient_id ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
