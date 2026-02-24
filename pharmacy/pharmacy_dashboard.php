<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

// -------------------- Low Stock Medicines --------------------
try {
    $stmt = $db->query("SELECT * FROM medicines WHERE stock <= 5 ORDER BY stock ASC");
    $lowStockMedicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $lowStockMedicines = [];
}

// -------------------- Recent Invoices --------------------
try {
    $stmt = $db->query("
        SELECT inv.invoice_id, p.full_name AS patient_name, inv.total_amount, inv.status, inv.created_at
        FROM invoices inv
        JOIN patients p ON inv.patient_id = p.patient_id
        ORDER BY inv.created_at DESC
        LIMIT 5
    ");
    $recentInvoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $recentInvoices = [];
}

// -------------------- Recent Prescriptions --------------------
try {
    $stmt = $db->query("
        SELECT pres.prescription_id, p.full_name AS patient_name, d.full_name AS doctor_name, pres.created_at
        FROM prescriptions pres
        JOIN patients p ON pres.patient_id = p.patient_id
        JOIN doctors doc ON pres.doctor_id = doc.doctor_id
        JOIN users d ON doc.user_id = d.id
        ORDER BY pres.created_at DESC
        LIMIT 5
    ");
    $recentPrescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $recentPrescriptions = [];
}

// -------------------- Quick Search --------------------
$searchResults = [];
$searchQuery = '';
if(isset($_GET['q']) && !empty($_GET['q'])){
    $searchQuery = $_GET['q'];
    try {
        $stmt = $db->prepare("
            SELECT inv.invoice_id, p.full_name AS patient_name, inv.total_amount, inv.status, inv.created_at
            FROM invoices inv
            JOIN patients p ON inv.patient_id = p.patient_id
            WHERE p.full_name LIKE :q OR inv.invoice_id LIKE :q
            ORDER BY inv.created_at DESC
        ");
        $stmt->execute([':q' => "%$searchQuery%"]);
        $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $searchResults = [];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pharmacy Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h3 class="mb-4">Pharmacy Dashboard</h3>

    <!-- Navigation Links -->
    <div class="mb-4">
        <a href="index.php" class="btn btn-primary me-2">Medicines</a>
        <a href="pharmacy_dashboard.php" class="btn btn-secondary me-2">Dashboard</a>
        <a href="../prescriptions/index.php" class="btn btn-success me-2">Prescriptions</a>
        <a href="../patients/index.php" class="btn btn-info">Patients</a>
    </div>

    <!-- Search Form -->
    <form class="d-flex mb-4" method="GET">
        <input class="form-control me-2" type="search" placeholder="Search patient or invoice" name="q" value="<?= htmlspecialchars($searchQuery) ?>">
        <button class="btn btn-primary" type="submit">Search</button>
    </form>

    <!-- Search Results -->
    <?php if(!empty($searchResults)): ?>
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                Search Results
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Invoice ID</th>
                            <th>Patient</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($searchResults as $inv): ?>
                            <tr>
                                <td><?= $inv['invoice_id'] ?></td>
                                <td><?= htmlspecialchars($inv['patient_name']) ?></td>
                                <td><?= number_format($inv['total_amount'],2) ?></td>
                                <td><?= $inv['status'] ?></td>
                                <td><?= $inv['created_at'] ?></td>
                                <td>
                                    <a href="dispense_medicine.php?invoice_id=<?= $inv['invoice_id'] ?>" class="btn btn-sm btn-success">Quick Dispense</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <!-- Low Stock Alert -->
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-danger text-white">
                    Low Stock Medicines (<= 5 units)
                </div>
                <div class="card-body table-responsive">
                    <?php if(!empty($lowStockMedicines)): ?>
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Stock</th>
                                    <th>Expiry Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($lowStockMedicines as $med): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($med['name']) ?></td>
                                        <td><?= $med['stock'] ?></td>
                                        <td><?= $med['expiry_date'] ?></td>
                                        <td>
                                            <a href="dispense_medicine.php?id=<?= $med['medicine_id'] ?>" class="btn btn-sm btn-success">Quick Dispense</a>
                                            <a href="edit_medicine.php?id=<?= $med['medicine_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-muted">All medicines are sufficiently stocked.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Invoices -->
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    Recent Invoices
                </div>
                <div class="card-body table-responsive">
                    <?php if(!empty($recentInvoices)): ?>
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Invoice ID</th>
                                    <th>Patient</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentInvoices as $inv): ?>
                                    <tr>
                                        <td><?= $inv['invoice_id'] ?></td>
                                        <td><?= htmlspecialchars($inv['patient_name']) ?></td>
                                        <td><?= number_format($inv['total_amount'],2) ?></td>
                                        <td><?= $inv['status'] ?></td>
                                        <td><?= $inv['created_at'] ?></td>
                                        <td>
                                            <a href="dispense_medicine.php?invoice_id=<?= $inv['invoice_id'] ?>" class="btn btn-sm btn-success">Quick Dispense</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-muted">No invoices found yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Prescriptions -->
        <div class="col-md-12 mt-3">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    Recent Prescriptions
                </div>
                <div class="card-body table-responsive">
                    <?php if(!empty($recentPrescriptions)): ?>
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Prescription ID</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentPrescriptions as $pres): ?>
                                    <tr>
                                        <td><?= $pres['prescription_id'] ?></td>
                                        <td><?= htmlspecialchars($pres['patient_name']) ?></td>
                                        <td><?= htmlspecialchars($pres['doctor_name']) ?></td>
                                        <td><?= $pres['created_at'] ?></td>
                                        <td>
                                            <a href="dispense_prescription.php?id=<?= $pres['prescription_id'] ?>" class="btn btn-sm btn-success">Dispense Prescription</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-muted">No prescriptions found yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
