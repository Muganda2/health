<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$patient_id = $_GET['patient_id'] ?? null;

if ($patient_id) {
    // Fetch invoices for specific patient
    $stmt = $db->prepare("
        SELECT i.invoice_id, i.total_amount, i.created_at, 
               p.full_name AS patient_name
        FROM pharmacy_invoices i
        JOIN patients p ON i.patient_id = p.patient_id
        WHERE i.patient_id = :patient_id
        ORDER BY i.invoice_id DESC
    ");
    $stmt->execute([':patient_id' => $patient_id]);
} else {
    // Fetch all invoices
    $stmt = $db->query("
        SELECT i.invoice_id, i.total_amount, i.created_at, 
               p.full_name AS patient_name
        FROM pharmacy_invoices i
        JOIN patients p ON i.patient_id = p.patient_id
        ORDER BY i.invoice_id DESC
    ");
}

$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pharmacy Invoices</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h3>
        <?= $patient_id ? "Patient Invoices" : "All Pharmacy Invoices" ?>
    </h3>

    <div class="mb-3">
        <a href="../dashboard/index.php" class="btn btn-secondary btn-sm">
            Back to Dashboard
        </a>
        <?php if ($patient_id): ?>
            <a href="../patients/index.php" class="btn btn-primary btn-sm">
                Back to Patients
            </a>
        <?php endif; ?>
    </div>

    <?php if ($invoices): ?>
    <table class="table table-bordered table-striped">
        <thead class="table-primary">
            <tr>
                <th>Invoice ID</th>
                <th>Patient</th>
                <th>Total Amount (KES)</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($invoices as $inv): ?>
            <tr>
                <td><?= $inv['invoice_id'] ?></td>
                <td><?= htmlspecialchars($inv['patient_name']) ?></td>
                <td><?= number_format($inv['total_amount'],2) ?></td>
                <td><?= $inv['created_at'] ?></td>
                <td>
                    <a href="invoice.php?invoice_id=<?= $inv['invoice_id'] ?>" 
                       class="btn btn-sm btn-info">
                       View
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="alert alert-info">
            No invoices found.
        </div>
    <?php endif; ?>
</div>

</body>
</html>
