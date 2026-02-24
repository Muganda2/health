<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

if(!isset($_GET['id'])){
    die("Prescription ID missing.");
}

$prescription_id = $_GET['id'];

// Fetch prescription + medicine + patient
$stmt = $db->prepare("
    SELECT p.*, 
           m.name AS medicine_name,
           m.price,
           m.stock,
           pt.full_name AS patient_name
    FROM prescriptions p
    JOIN medicines m ON p.medicine_id = m.medicine_id
    JOIN patients pt ON p.patient_id = pt.patient_id
    WHERE p.prescription_id = :id
");
$stmt->execute([':id' => $prescription_id]);
$prescription = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$prescription){
    die("Prescription not found.");
}

if($prescription['status'] === 'dispensed'){
    die("Already dispensed.");
}

// Check stock
if($prescription['quantity'] > $prescription['stock']){
    die("Not enough stock.");
}

$total = $prescription['price'] * $prescription['quantity'];

try {
    $db->beginTransaction();

    // Deduct stock
    $updateStock = $db->prepare("
        UPDATE medicines 
        SET stock = stock - :qty 
        WHERE medicine_id = :mid
    ");
    $updateStock->execute([
        ':qty' => $prescription['quantity'],
        ':mid' => $prescription['medicine_id']
    ]);

    // Insert invoice
    $insertInvoice = $db->prepare("
        INSERT INTO pharmacy_invoices 
        (prescription_id, patient_id, total_amount)
        VALUES (:pid, :patient_id, :total)
    ");
    $insertInvoice->execute([
        ':pid' => $prescription_id,
        ':patient_id' => $prescription['patient_id'],
        ':total' => $total
    ]);

    $invoice_id = $db->lastInsertId();

    // Mark prescription dispensed
    $updatePrescription = $db->prepare("
        UPDATE prescriptions 
        SET status = 'dispensed'
        WHERE prescription_id = :id
    ");
    $updatePrescription->execute([':id' => $prescription_id]);

    $db->commit();

    header("Location: receipt.php?id=".$invoice_id);
    exit;

} catch(Exception $e){
    $db->rollBack();
    die("Error: " . $e->getMessage());
}
