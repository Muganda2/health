<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$stmt = $db->query("
    SELECT 
        p.prescription_id,
        p.created_at,
        p.dosage,
        p.quantity,
        p.instructions,
        p.notes,
        pat.full_name AS patient_name,
        m.name AS medicine_name,
        u.full_name AS doctor_name
    FROM prescriptions p
    JOIN patients pat ON p.patient_id = pat.patient_id
    JOIN medicines m ON p.medicine_id = m.medicine_id
    JOIN appointments a ON p.appointment_id = a.appointment_id
    JOIN doctors d ON a.doctor_id = d.doctor_id
    JOIN users u ON d.user_id = u.id
    ORDER BY p.created_at DESC
");

$prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Prescriptions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="d-flex justify-content-between mb-3">
        <h3>Prescriptions</h3>
        <a href="add_prescription.php" class="btn btn-primary">+ Add Prescription</a>
    </div>

    <table class="table table-bordered table-striped table-hover">
        <thead class="table-primary">
            <tr>
                <th>Date</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Medicine</th>
                <th>Dosage</th>
                <th>Qty</th>
                <th>Instructions</th>
                <th>Notes</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($prescriptions as $p): ?>
            <tr>
                <td><?= $p['created_at'] ?></td>
                <td><?= htmlspecialchars($p['patient_name']) ?></td>
                <td><?= htmlspecialchars($p['doctor_name']) ?></td>
                <td><?= htmlspecialchars($p['medicine_name']) ?></td>
                <td><?= htmlspecialchars($p['dosage']) ?></td>
                <td><?= $p['quantity'] ?></td>
                <td><?= htmlspecialchars($p['instructions']) ?></td>
                <td><?= htmlspecialchars($p['notes']) ?></td>
                <td>
                    <a href="../pharmacy/dispense_from_prescription.php?id=<?= $p['prescription_id'] ?>"
                       class="btn btn-sm btn-success">
                       Dispense
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>
