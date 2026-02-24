<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

// Fetch patients
$patients = $db->query("SELECT patient_id, full_name FROM patients ORDER BY full_name ASC")
               ->fetchAll(PDO::FETCH_ASSOC);

// Fetch medicines (only in stock)
$medicines = $db->query("SELECT * FROM medicines WHERE stock > 0 ORDER BY name ASC")
                ->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $patient_id = $_POST['patient_id'];
    $medicine_id = $_POST['medicine_id'];
    $quantity = (int) $_POST['quantity'];

    // Get medicine details
    $stmt = $db->prepare("SELECT stock, price FROM medicines WHERE medicine_id = ?");
    $stmt->execute([$medicine_id]);
    $medicine = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$medicine) {
        die("Medicine not found.");
    }

    if ($quantity <= 0) {
        die("Invalid quantity.");
    }

    if ($medicine['stock'] < $quantity) {
        die("Not enough stock available.");
    }

    $total_price = $medicine['price'] * $quantity;

    try {
        $db->beginTransaction();

        // Insert invoice
        $stmt = $db->prepare("INSERT INTO pharmacy_invoices 
                              (patient_id, medicine_id, quantity, total_price)
                              VALUES (?, ?, ?, ?)");
        $stmt->execute([$patient_id, $medicine_id, $quantity, $total_price]);

        // Reduce stock
        $stmt = $db->prepare("UPDATE medicines 
                              SET stock = stock - ? 
                              WHERE medicine_id = ?");
        $stmt->execute([$quantity, $medicine_id]);

        $db->commit();

        header("Location: pharmacy_dashboard.php?success=1");
        exit;

    } catch (Exception $e) {
        $db->rollBack();
        die("Error dispensing medicine: " . $e->getMessage());
    }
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
    <h3 class="mb-4">Dispense Medicine</h3>

    <a href="pharmacy_dashboard.php" class="btn btn-secondary mb-3">← Back to Dashboard</a>

    <form method="POST" class="card p-4 shadow-sm">

        <div class="mb-3">
            <label class="form-label">Select Patient</label>
            <select name="patient_id" class="form-select" required>
                <option value="">-- Select Patient --</option>
                <?php foreach ($patients as $p): ?>
                    <option value="<?= $p['patient_id'] ?>">
                        <?= htmlspecialchars($p['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Select Medicine</label>
            <select name="medicine_id" class="form-select" required>
                <option value="">-- Select Medicine --</option>
                <?php foreach ($medicines as $m): ?>
                    <option value="<?= $m['medicine_id'] ?>">
                        <?= htmlspecialchars($m['name']) ?> 
                        (Stock: <?= $m['stock'] ?> | KES <?= $m['price'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Quantity</label>
            <input type="number" name="quantity" class="form-control" min="1" required>
        </div>

        <button type="submit" class="btn btn-success">
            Dispense & Generate Invoice
        </button>

    </form>
</div>

</body>
</html>
