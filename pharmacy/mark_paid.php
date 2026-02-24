<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$invoice_id = $_POST['invoice_id'] ?? null;

if (!$invoice_id) {
    die("Invoice ID missing");
}

$db->beginTransaction();

try {
    // Update invoice status
    $stmt = $db->prepare("
        UPDATE pharmacy_invoices 
        SET status = 'Paid'
        WHERE invoice_id = :id
    ");
    $stmt->execute([':id' => $invoice_id]);

    // Deduct medicine stock
    $stmt = $db->prepare("
        SELECT medicine_id, quantity 
        FROM pharmacy_invoice_items 
        WHERE invoice_id = :id
    ");
    $stmt->execute([':id' => $invoice_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $deduct = $db->prepare("
            UPDATE medicines 
            SET stock = stock - :qty
            WHERE medicine_id = :mid
        ");
        $deduct->execute([
            ':qty' => $item['quantity'],
            ':mid' => $item['medicine_id']
        ]);
    }

    $db->commit();
    header("Location: invoice.php?invoice_id=$invoice_id");
} catch (Exception $e) {
    $db->rollBack();
    die("Error: " . $e->getMessage());
}
