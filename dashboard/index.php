<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

// -------------------- General Stats --------------------

// Total Patients
try {
    $stmt = $db->query("SELECT COUNT(*) as total FROM patients");
    $totalPatients = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
} catch(PDOException $e) { $totalPatients = 0; }

// Total Doctors
try {
    $stmt = $db->query("SELECT COUNT(*) as total FROM doctors");
    $totalDoctors = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
} catch(PDOException $e) { $totalDoctors = 0; }

// Today's Appointments
try {
    $today = date('Y-m-d');
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM appointments WHERE DATE(appointment_date) = :today");
    $stmt->bindParam(":today", $today);
    $stmt->execute();
    $todaysAppointments = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
} catch(PDOException $e) { $todaysAppointments = 0; }

// Total Revenue (sum of all paid invoices)
try {
    $stmt = $db->query("SELECT SUM(total_amount) as revenue FROM invoices WHERE status='Paid'");
    $totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'] ?? 0;
} catch(PDOException $e) { $totalRevenue = 0; }

// Low Stock Medicines (<= 5 units)
try {
    $stmt = $db->query("SELECT COUNT(*) as low_stock FROM medicines WHERE stock <= 5");
    $lowStockMedicines = $stmt->fetch(PDO::FETCH_ASSOC)['low_stock'] ?? 0;
} catch(PDOException $e) { $lowStockMedicines = 0; }

// Recent Activities (latest 5 audit logs)
try {
    $stmt = $db->query("SELECT audit_logs.action, users.full_name 
                        FROM audit_logs 
                        JOIN users ON audit_logs.user_id = users.id 
                        ORDER BY audit_logs.created_at DESC LIMIT 5");
    $recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) { $recentActivities = []; }

// -------------------- Doctor-specific Stats --------------------
try {
    $stmt = $db->query("
        SELECT d.doctor_id, u.full_name,
               COUNT(a.appointment_id) as total_appointments,
               SUM(CASE WHEN DATE(a.appointment_date)=CURDATE() THEN 1 ELSE 0 END) as todays_appointments,
               SUM(CASE WHEN a.status='Completed' THEN 1 ELSE 0 END) as completed_appointments
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        LEFT JOIN appointments a ON d.doctor_id = a.doctor_id
        GROUP BY d.doctor_id
        ORDER BY u.full_name
    ");
    $doctorStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) { $doctorStats = []; }
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-dark bg-primary">
    <div class="container-fluid">
        <span class="navbar-brand">Hospital Dashboard</span>
        <a href="../auth/logout.php" class="btn btn-light btn-sm">Logout</a>
    </div>
</nav>

<div class="container mt-4">
    <h4>Welcome, <?= $_SESSION['role'] ?></h4>

    <!-- Navigation Buttons -->
    <div class="mb-4">
        <a href="../patients/index.php" class="btn btn-success btn-sm">View Patients</a>
        <a href="../patients/add_patient.php" class="btn btn-primary btn-sm">Add Patient</a>
        <a href="../doctors/index.php" class="btn btn-warning btn-sm">Manage Doctors</a>
        <a href="../appointments/index.php" class="btn btn-info btn-sm">Appointments</a>
    </div>

    <!-- General Stats Cards -->
    <div class="row mt-2 g-3">
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Total Patients</h6>
                    <h3><?= $totalPatients ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Total Doctors</h6>
                    <h3><?= $totalDoctors ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Today's Appointments</h6>
                    <h3><?= $todaysAppointments ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Total Revenue (KES)</h6>
                    <h3><?= number_format($totalRevenue, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Low Stock Medicines</h6>
                    <h3><?= $lowStockMedicines ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Doctor Stats -->
    <h5 class="mt-5">Appointments per Doctor</h5>
    <div class="row mt-2 g-3">
        <?php if(!empty($doctorStats)): ?>
            <?php foreach($doctorStats as $doc): ?>
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-info text-white">
                        <?= htmlspecialchars($doc['full_name']) ?>
                    </div>
                    <div class="card-body">
                        <p><strong>Total Appointments:</strong> <?= $doc['total_appointments'] ?></p>
                        <p><strong>Today's Appointments:</strong> <?= $doc['todays_appointments'] ?></p>
                        <p><strong>Completed:</strong> <?= $doc['completed_appointments'] ?></p>
                        <a href="../appointments/index.php?doctor_id=<?= $doc['doctor_id'] ?>" class="btn btn-sm btn-primary">View Appointments</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12"><p>No doctors found.</p></div>
        <?php endif; ?>
    </div>

    <!-- Recent Activities -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white">
                    Recent Activities
                </div>
                <div class="card-body">
                    <?php if(!empty($recentActivities)): ?>
                        <ul class="list-group">
                        <?php foreach($recentActivities as $activity): ?>
                            <li class="list-group-item">
                                <strong><?= htmlspecialchars($activity['full_name']) ?>:</strong> 
                                <?= htmlspecialchars($activity['action']) ?>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p>No recent activities found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

</body>
</html>
