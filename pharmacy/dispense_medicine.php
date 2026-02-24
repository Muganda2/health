<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$prescription_id = $_GET['prescription_id'] ?? null;
if (!$prescription_id) die("Prescription ID is required.");

// Fetch prescription details
$stmt = $db->prepare("
    SELECT p.*, m.name AS medicine_name, m.stock, m.price, pat.full_name AS patient_name
    FROM prescriptions p
    JOIN medicines m ON p.medicine_id = m.medicine_id
    JOIN patients pat ON p.patient_id = pat.patient_id
    WHERE p.prescription_id = :pid
");
$stmt->execute([':pid' => $prescription_id]);
$prescription = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prescription) die("Prescription not found.");

// Check if already dispensed
if ($prescription['status'] === 'dispensed') {
    die("Prescription already dispensed.");
}

// Check stock
if ($prescription['quantity'] > $prescription['stock']) {
    die("Insufficient stock for this medicine.");
}

try {
    $db->beginTransaction();

    // 1️⃣ Reduce stock
    $stmt = $db->prepare("UPDATE medicines SET stock = stock - :qty WHERE medicine_id = :mid");
    $stmt->execute([
        ':qty' => $prescription['quantity'],
        ':mid' => $prescription['medicine_id']
    ]);

    // 2️⃣ Update prescription as dispensed
    $stmt = $db->prepare("UPDATE prescriptions SET status='dispensed' WHERE prescription_id = :pid");
    $stmt->execute([':pid' => $prescription_id]);

    // 3️⃣ Create invoice
    $total_amount = $prescription['quantity'] * $prescription['price'];
    $stmt = $db->prepare("
        INSERT INTO pharmacy_invoices (prescription_id, patient_id, total_amount)
        VALUES (:pid, :patid, :total)
    ");
    $stmt->execute([
        ':pid' => $prescription_id,
        ':patid' => $prescription['patient_id'],
        ':total' => $total_amount
    ]);

    $invoice_id = $db->lastInsertId();

    // 4️⃣ Add invoice item
    $stmt = $db->prepare("
        INSERT INTO pharmacy_invoice_items (invoice_id, medicine_id, quantity, price, total)
        VALUES (:invoice_id, :mid, :qty, :price, :total)
    ");
    $stmt->execute([
        ':invoice_id' => $invoice_id,
        ':mid' => $prescription['medicine_id'],
        ':qty' => $prescription['quantity'],
        ':price' => $prescription['price'],
        ':total' => $total_amount
    ]);

    $db->commit();
    echo "Prescription dispensed successfully! <a href='invoice.php?invoice_id=$invoice_id'>View Invoice</a>";

} catch (PDOException $e) {
    $db->rollBack();
    die("Error dispensing medicine: " . $e->getMessage());
}
