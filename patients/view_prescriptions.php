<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();
$patient_id = $_GET['patient_id'] ?? null;
if(!$patient_id) die("Patient ID required.");

$patientStmt = $db->prepare("SELECT * FROM patients WHERE patient_id = :pid");
$patientStmt->execute([':pid'=>$patient_id]);
$patient = $patientStmt->fetch(PDO::FETCH_ASSOC);

// Fetch prescriptions with doctor & medicine names
$stmt = $db->prepare("
    SELECT p.*, m.name AS medicine_name, u.full_name AS doctor_name
    FROM prescriptions p
    LEFT JOIN doctors d ON p.doctor_id = d.doctor_id
    LEFT JOIN users u ON d.user_id = u.id
    LEFT JOIN medicines m ON p.medicine_id = m.medicine_id
    WHERE p.patient_id = :pid
    ORDER BY p.created_at DESC
");
$stmt->execute([':pid'=>$patient_id]);
$prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Prescriptions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h3>Prescriptions for <?= htmlspecialchars($patient['full_name']) ?></h3>
    <a href="add_prescription.php?patient_id=<?= $patient_id ?>" class="btn btn-primary btn-sm mb-3">+ Add Prescription</a>

    <?php if($prescriptions): ?>
    <table class="table table-bordered table-striped table-hover">
        <thead class="table-primary">
            <tr>
                <th>Date</th>
                <th>Doctor</th>
                <th>Medicine</th>
                <th>Dosage</th>
                <th>Qty</th>
                <th>Instructions</th>
                <th>Notes</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($prescriptions as $p): ?>
            <tr>
                <td><?= $p['created_at'] ?></td>
                <td><?= htmlspecialchars($p['doctor_name'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($p['medicine_name'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($p['dosage']) ?></td>
                <td><?= $p['quantity'] ?></td>
                <td><?= htmlspecialchars($p['instructions']) ?></td>
                <td><?= htmlspecialchars($p['notes']) ?></td>
                <td>
                    <?php if($p['status']=='dispensed'): ?>
                        <span class="badge bg-success">Dispensed</span>
                    <?php else: ?>
                        <span class="badge bg-warning">Pending</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if($p['status']=='pending'): ?>
                        <a href="../pharmacy/dispense_medicine.php?prescription_id=<?= $p['prescription_id'] ?>" 
                           class="btn btn-sm btn-success">Dispense</a>
                    <?php endif; ?>
                    <a href="../pharmacy/invoice.php?prescription_id=<?= $p['prescription_id'] ?>" 
                       class="btn btn-sm btn-info">Invoice</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="alert alert-info">No prescriptions found.</div>
    <?php endif; ?>
</div>
</body>
</html>
