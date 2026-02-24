<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

// Fetch patients, doctors, medicines for the dropdowns
$patients = $db->query("SELECT patient_id, full_name FROM patients ORDER BY full_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$doctors = $db->query("SELECT doc.doctor_id, u.full_name 
                       FROM doctors doc
                       JOIN users u ON doc.user_id = u.id
                       ORDER BY u.full_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$medicines = $db->query("SELECT medicine_id, name, stock FROM medicines ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $stmt = $db->prepare("INSERT INTO prescriptions 
        (patient_id, doctor_id, medicine_id, dosage, instructions)
        VALUES (:patient_id, :doctor_id, :medicine_id, :dosage, :instructions)");
    
    $stmt->execute([
        ':patient_id'=>$_POST['patient_id'],
        ':doctor_id'=>$_POST['doctor_id'],
        ':medicine_id'=>$_POST['medicine_id'],
        ':dosage'=>$_POST['dosage'],
        ':instructions'=>$_POST['instructions']
    ]);

    header("Location: index.php");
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
    <h3>Add Prescription</h3>
    <form method="POST" class="mt-3">
        <div class="mb-3">
            <label>Patient</label>
            <select name="patient_id" class="form-control" required>
                <option value="">-- Select Patient --</option>
                <?php foreach($patients as $p): ?>
                    <option value="<?= $p['patient_id'] ?>"><?= htmlspecialchars($p['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Doctor</label>
            <select name="doctor_id" class="form-control" required>
                <option value="">-- Select Doctor --</option>
                <?php foreach($doctors as $d): ?>
                    <option value="<?= $d['doctor_id'] ?>"><?= htmlspecialchars($d['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Medicine</label>
            <select name="medicine_id" class="form-control" required>
                <option value="">-- Select Medicine --</option>
                <?php foreach($medicines as $m): ?>
                    <option value="<?= $m['medicine_id'] ?>"><?= htmlspecialchars($m['name']) ?> (Stock: <?= $m['stock'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Dosage</label>
            <input type="text" name="dosage" class="form-control" required placeholder="e.g., 1 tablet twice daily">
        </div>

        <div class="mb-3">
            <label>Instructions</label>
            <textarea name="instructions" class="form-control" placeholder="Any additional instructions"></textarea>
        </div>

        <button type="submit" class="btn btn-success">Save Prescription</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
