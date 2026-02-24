<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

// Optional filters
$patient_id = $_GET['patient_id'] ?? null;
$doctor_id = $_GET['doctor_id'] ?? null;

// Fetch appointments with patient and doctor info
$query = "
    SELECT a.appointment_id, p.full_name AS patient_name, d.specialization, u.full_name AS doctor_name, 
           a.appointment_date, a.status
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    JOIN doctors d ON a.doctor_id = d.doctor_id
    JOIN users u ON d.user_id = u.id
    WHERE 1=1
";

$params = [];

if ($patient_id) {
    $query .= " AND a.patient_id = :patient_id";
    $params[':patient_id'] = $patient_id;
}

if ($doctor_id) {
    $query .= " AND a.doctor_id = :doctor_id";
    $params[':doctor_id'] = $doctor_id;
}

$query .= " ORDER BY a.appointment_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all patients and doctors for filters and add/edit forms
$patients = $db->query("SELECT patient_id, full_name FROM patients ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$doctors = $db->query("
    SELECT d.doctor_id, u.full_name 
    FROM doctors d 
    JOIN users u ON d.user_id = u.id 
    ORDER BY u.full_name
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Appointments Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h3 class="mb-4">Appointments</h3>

    <div class="mb-3">
        <a href="add_appointment.php" class="btn btn-primary">+ Add Appointment</a>
    </div>

    <!-- Filters -->
    <form class="row g-3 mb-3" method="GET">
        <div class="col-md-4">
            <select name="patient_id" class="form-select">
                <option value="">-- Filter by Patient --</option>
                <?php foreach($patients as $p): ?>
                    <option value="<?= $p['patient_id'] ?>" <?= ($p['patient_id']==$patient_id)?'selected':'' ?>>
                        <?= htmlspecialchars($p['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <select name="doctor_id" class="form-select">
                <option value="">-- Filter by Doctor --</option>
                <?php foreach($doctors as $d): ?>
                    <option value="<?= $d['doctor_id'] ?>" <?= ($d['doctor_id']==$doctor_id)?'selected':'' ?>>
                        <?= htmlspecialchars($d['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <button class="btn btn-secondary" type="submit">Filter</button>
            <a href="index.php" class="btn btn-light">Reset</a>
        </div>
    </form>

    <?php if(!empty($appointments)): ?>
    <table class="table table-bordered table-striped table-hover">
        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Specialization</th>
                <th>Date & Time</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($appointments as $a): ?>
            <tr>
                <td><?= $a['appointment_id'] ?></td>
                <td><?= htmlspecialchars($a['patient_name']) ?></td>
                <td><?= htmlspecialchars($a['doctor_name']) ?></td>
                <td><?= htmlspecialchars($a['specialization']) ?></td>
                <td><?= $a['appointment_date'] ?></td>
                <td><?= $a['status'] ?></td>
                <td>
                    <a href="edit_appointment.php?id=<?= $a['appointment_id'] ?>" class="btn btn-sm btn-warning mb-1">Edit</a>
                    <a href="delete_appointment.php?id=<?= $a['appointment_id'] ?>" 
                       class="btn btn-sm btn-danger mb-1" 
                       onclick="return confirm('Are you sure you want to delete this appointment?');">
                       Delete
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="alert alert-info">No appointments found.</div>
    <?php endif; ?>
</div>

</body>
</html>
