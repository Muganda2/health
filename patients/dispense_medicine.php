<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();
$prescription_id = $_GET['prescription_id'] ?? null;
if(!$prescription_id) die("Prescription ID required.");

// Start transaction
try {
    $db->beginTransaction();

    // Fetch prescription
    $stmt = $db->prepare("SELECT * FROM prescriptions WHERE prescription_id = :pid FOR UPDATE");
    $stmt->execute([':pid'=>$prescription_id]);
    $pres = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$pres) throw new Exception("Prescription not found.");

    if($pres['status']=='dispensed') throw new Exception("Already dispensed.");

    // Decrease medicine stock
    $stmt = $db->prepare("UPDATE medicines SET stock = stock - :qty WHERE medicine_id = :mid AND stock >= :qty");
    $stmt->execute([':qty'=>$pres['quantity'], ':mid'=>$pres['medicine_id']]);
    if($stmt->rowCount()===0) throw new Exception("Insufficient stock.");

    // Mark prescription dispensed
    $stmt = $db->prepare("UPDATE prescriptions SET status='dispensed' WHERE prescription_id=:pid");
    $stmt->execute([':pid'=>$prescription_id]);

    // Create pharmacy invoice
    $stmt = $db->prepare("INSERT INTO pharmacy_invoices (prescription_id, patient_id, total_amount, created_at)
                          VALUES (:pid, :patient_id, :total, NOW())");
    // Assume price from medicines table
    $medPriceStmt = $db->prepare("SELECT price FROM medicines WHERE medicine_id=:mid");
    $medPriceStmt->execute([':mid'=>$pres['medicine_id']]);
    $price = $medPriceStmt->fetchColumn() ?? 0;

    $stmt->execute([
        ':pid'=>$prescription_id,
        ':patient_id'=>$pres['patient_id'],
        ':total'=>$price * $pres['quantity']
    ]);

    $db->commit();
    header("Location: ../patients/view_prescriptions.php?patient_id=".$pres['patient_id']);
    exit;

} catch(Exception $e){
    $db->rollBack();
    die("Error dispensing medicine: ".$e->getMessage());
}
