<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

// Fetch all patients
$stmt = $db->query("SELECT * FROM patients ORDER BY patient_id DESC");
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch appointments count per patient
$appointmentsStmt = $db->query("
    SELECT patient_id, COUNT(*) as total_appointments 
    FROM appointments 
    GROUP BY patient_id
");
$appointmentsData = $appointmentsStmt->fetchAll(PDO::FETCH_KEY_PAIR); // [patient_id => count]
?>

<!DOCTYPE html>
<html>
<head>
    <title>Patients Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h3 class="mb-4">Patients List</h3>

    <!-- Top Buttons -->
    <div class="mb-3 d-flex gap-2 flex-wrap">
        <a href="add_patient.php" class="btn btn-primary">+ Add Patient</a>
        <a href="add_history.php" class="btn btn-success">+ Add Medical History</a>
        <a href="../dashboard/index.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if (!empty($patients)): ?>
    <table class="table table-bordered table-striped table-hover align-middle">
        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Gender</th>
                <th>DOB</th>
                <th>Phone</th>
                <th>Blood Group</th>
                <th>Insurance</th>
                <th>Total Appointments</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($patients as $p): ?>
                <tr>
                    <td><?= $p['patient_id'] ?></td>
                    <td><?= htmlspecialchars($p['full_name']) ?></td>
                    <td><?= htmlspecialchars($p['gender']) ?></td>
                    <td><?= htmlspecialchars($p['date_of_birth']) ?></td>
                    <td><?= htmlspecialchars($p['phone']) ?></td>
                    <td><?= htmlspecialchars($p['blood_group']) ?></td>
                    <td><?= htmlspecialchars($p['insurance_provider']) ?></td>
                    <td><?= $appointmentsData[$p['patient_id']] ?? 0 ?></td>
                    <td><?= $p['created_at'] ?></td>
                    <td class="d-flex flex-column gap-1">

                        <!-- Patient Actions -->
                        <a href="edit_patient.php?id=<?= $p['patient_id'] ?>" 
                           class="btn btn-sm btn-warning">Edit</a>

                        <a href="delete_patient.php?id=<?= $p['patient_id'] ?>" 
                           class="btn btn-sm btn-danger" 
                           onclick="return confirm('Are you sure you want to delete this patient?');">
                           Delete
                        </a>

                        <a href="../appointments/index.php?patient_id=<?= $p['patient_id'] ?>" 
                           class="btn btn-sm btn-info">View Appointments</a>

                        <a href="add_history.php?patient_id=<?= $p['patient_id'] ?>" 
                           class="btn btn-sm btn-success">Add Medical History</a>

                        <a href="view_history.php?patient_id=<?= $p['patient_id'] ?>" 
                           class="btn btn-sm btn-primary">View Medical History</a>

                        <a href="add_prescription.php?patient_id=<?= $p['patient_id'] ?>" 
                           class="btn btn-sm btn-dark">Add Prescription</a>

                        <a href="view_prescriptions.php?patient_id=<?= $p['patient_id'] ?>" 
                           class="btn btn-sm btn-secondary">View Prescriptions</a>

                        <!-- ✅ FIXED: View Pharmacy Invoices -->
                        <a href="../pharmacy/index.php?patient_id=<?= $p['patient_id'] ?>" 
                           class="btn btn-sm btn-success">
                           View Invoices
                        </a>

                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="alert alert-info">
            No patients found. Click "Add Patient" to create one.
        </div>
    <?php endif; ?>
</div>

</body>
</html>
