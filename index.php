<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

// -------------------- Stats --------------------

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
    $stmt = $db->query("SELECT SUM(total_amount) as revenue FROM pharmacy_invoices WHERE status='Paid'");
    $totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'] ?? 0;
} catch(PDOException $e) { $totalRevenue = 0; }

// Low Stock Medicines (<= 5 units)
try {
    $stmt = $db->query("SELECT COUNT(*) as low_stock FROM medicines WHERE stock <= 5");
    $lowStockMedicines = $stmt->fetch(PDO::FETCH_ASSOC)['low_stock'] ?? 0;
} catch(PDOException $e) { $lowStockMedicines = 0; }

// Total Invoices
try {
    $stmt = $db->query("SELECT COUNT(*) as total_invoices FROM pharmacy_invoices");
    $totalInvoices = $stmt->fetch(PDO::FETCH_ASSOC)['total_invoices'] ?? 0;
} catch(PDOException $e) { $totalInvoices = 0; }

// Recent Activities (latest 5 audit logs)
try {
    $stmt = $db->query("SELECT audit_logs.action, users.full_name 
                        FROM audit_logs 
                        JOIN users ON audit_logs.user_id = users.id 
                        ORDER BY audit_logs.created_at DESC LIMIT 5");
    $recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) { $recentActivities = []; }

?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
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

    <div class="row mt-4 g-3">
        <!-- Total Patients -->
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Total Patients</h6>
                    <h3><?= $totalPatients ?></h3>
                </div>
            </div>
        </div>

        <!-- Total Doctors -->
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Total Doctors</h6>
                    <h3><?= $totalDoctors ?></h3>
                </div>
            </div>
        </div>

        <!-- Today's Appointments -->
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Today's Appointments</h6>
                    <h3><?= $todaysAppointments ?></h3>
                </div>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Total Revenue (KES)</h6>
                    <h3><?= number_format($totalRevenue, 2) ?></h3>
                </div>
            </div>
        </div>

        <!-- Low Stock Medicines -->
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Low Stock Medicines</h6>
                    <h3><?= $lowStockMedicines ?></h3>
                </div>
            </div>
        </div>

        <!-- Total Pharmacy Invoices -->
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Total Invoices</h6>
                    <h3><?= $totalInvoices ?></h3>
                    <a href="../pharmacy/index.php" class="btn btn-sm btn-primary mt-2">View Invoices</a>
                </div>
            </div>
        </div>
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
