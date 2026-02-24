<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$prescription_id = $_GET['id'] ?? null;
if(!$prescription_id) die("Prescription ID missing.");

$stmt = $db->prepare("
    SELECT p.*, m.name, m.stock
    FROM prescriptions p
    JOIN medicines m ON p.medicine_id = m.medicine_id
    WHERE p.prescription_id = :id
");
$stmt->execute([':id'=>$prescription_id]);
$prescription = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$prescription) die("Prescription not found.");

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    if($prescription['stock'] < $prescription['quantity']){
        die("Insufficient stock.");
    }

    // Reduce stock
    $update = $db->prepare("
        UPDATE medicines 
        SET stock = stock - :qty 
        WHERE medicine_id = :mid
    ");
    $update->execute([
        ':qty'=>$prescription['quantity'],
        ':mid'=>$prescription['medicine_id']
    ]);

    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dispense Medicine</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h3>Dispense Medicine</h3>

    <div class="card p-4 shadow-sm">
        <p><strong>Medicine:</strong> <?= htmlspecialchars($prescription['name']) ?></p>
        <p><strong>Dosage:</strong> <?= htmlspecialchars($prescription['dosage']) ?></p>
        <p><strong>Quantity:</strong> <?= $prescription['quantity'] ?></p>
        <p><strong>Available Stock:</strong> <?= $prescription['stock'] ?></p>

        <form method="POST">
            <button type="submit" class="btn btn-success">Confirm Dispense</button>
            <a href="../prescriptions/index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

</body>
</html>
