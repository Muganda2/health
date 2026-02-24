<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';
$db = (new Database())->connect();

if(isset($_GET['patient_id'])){
    $patient_id = $_GET['patient_id'];

    // Fetch patient prescriptions
    $stmt = $db->prepare("
        SELECT p.prescription_id, m.name, m.price, p.dosage
        FROM prescriptions p
        JOIN medicines m ON p.medicine_id = m.medicine_id
        WHERE p.patient_id = :pid
    ");
    $stmt->execute([':pid'=>$patient_id]);
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Generate invoice when form submitted
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $total = array_sum($_POST['total_amount']);
    $stmt = $db->prepare("INSERT INTO pharmacy_invoices (patient_id, total_amount) VALUES (:pid,:total)");
    $stmt->execute([':pid'=>$_POST['patient_id'], ':total'=>$total]);
    $invoice_id = $db->lastInsertId();

    // Insert invoice items
    foreach($_POST['medicine_id'] as $i=>$med_id){
        $stmt = $db->prepare("INSERT INTO pharmacy_invoice_items (invoice_id, medicine_id, quantity, price) VALUES (:inv,:med,:qty,:price)");
        $stmt->execute([
            ':inv'=>$invoice_id,
            ':med'=>$med_id,
            ':qty'=>$_POST['quantity'][$i],
            ':price'=>$_POST['total_amount'][$i]
        ]);

        // Reduce stock
        $stmt = $db->prepare("UPDATE medicines SET stock = stock - :qty WHERE medicine_id = :mid");
        $stmt->execute([':qty'=>$_POST['quantity'][$i], ':mid'=>$med_id]);
    }

    echo "<script>alert('Invoice generated successfully!'); window.location='index.php';</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dispense Medication</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h3>Dispense Medication - Patient ID <?= $patient_id ?? '' ?></h3>

    <?php if(!empty($prescriptions)): ?>
    <form method="POST">
        <input type="hidden" name="patient_id" value="<?= $patient_id ?>">
        <table class="table table-bordered">
            <thead class="table-primary">
                <tr>
                    <th>Medicine</th>
                    <th>Dosage</th>
                    <th>Quantity</th>
                    <th>Price (KES)</th>
                    <th>Total (KES)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($prescriptions as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars($p['dosage']) ?></td>
                    <td>
                        <input type="number" name="quantity[]" class="form-control" value="1" min="1" required>
                        <input type="hidden" name="medicine_id[]" value="<?= $p['prescription_id'] ?>">
                        <input type="hidden" name="total_amount[]" value="<?= $p['price'] ?>">
                    </td>
                    <td><?= number_format($p['price'],2) ?></td>
                    <td><?= number_format($p['price'],2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <button type="submit" class="btn btn-success">Generate Invoice & Dispense</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
    <?php else: ?>
        <div class="alert alert-info">No prescriptions found for this patient.</div>
    <?php endif; ?>
</div>
</body>
</html>
