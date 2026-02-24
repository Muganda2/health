<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$patient_id = $_GET['patient_id'] ?? null;

if(!$patient_id){
    die("Patient ID is required.");
}

$patient = $db->prepare("SELECT * FROM patients WHERE patient_id = :pid");
$patient->execute([':pid' => $patient_id]);
$patient = $patient->fetch(PDO::FETCH_ASSOC);

$history = $db->prepare("
    SELECT mh.*, u.full_name AS doctor_name
    FROM medical_history mh
    JOIN doctors d ON mh.doctor_id = d.doctor_id
    JOIN users u ON d.user_id = u.id
    WHERE mh.patient_id = :pid
    ORDER BY mh.created_at DESC
");
$history->execute([':pid' => $patient_id]);
$history = $history->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Patient History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h3>Medical History of <?= htmlspecialchars($patient['full_name']) ?></h3>
    <a href="index.php" class="btn btn-secondary btn-sm mb-3">Back to Patients</a>

    <?php if($history): ?>
        <table class="table table-bordered table-striped">
            <thead class="table-primary">
                <tr>
                    <th>Date</th>
                    <th>Doctor</th>
                    <th>Diagnosis</th>
                    <th>Prescription</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($history as $h): ?>
                <tr>
                    <td><?= $h['created_at'] ?></td>
                    <td><?= htmlspecialchars($h['doctor_name']) ?></td>
                    <td><?= htmlspecialchars($h['diagnosis']) ?></td>
                    <td><?= htmlspecialchars($h['prescription']) ?></td>
                    <td><?= htmlspecialchars($h['notes']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No history found for this patient.</p>
    <?php endif; ?>
</div>
</body>
</html>
