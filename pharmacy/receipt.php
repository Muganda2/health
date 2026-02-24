<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../lib/fpdf.php';

$db = (new Database())->connect();

$invoice_id = $_GET['id'];

$stmt = $db->prepare("
    SELECT i.*, 
           p.full_name AS patient_name,
           m.name AS medicine_name,
           pr.quantity,
           m.price
    FROM pharmacy_invoices i
    JOIN prescriptions pr ON i.prescription_id = pr.prescription_id
    JOIN medicines m ON pr.medicine_id = m.medicine_id
    JOIN patients p ON i.patient_id = p.patient_id
    WHERE i.invoice_id = :id
");
$stmt->execute([':id' => $invoice_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$data){
    die("Invoice not found.");
}

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);

$pdf->Cell(0,10,'Hospital Pharmacy Receipt',0,1,'C');
$pdf->Ln(10);

$pdf->SetFont('Arial','',12);
$pdf->Cell(0,10,'Invoice ID: '.$data['invoice_id'],0,1);
$pdf->Cell(0,10,'Patient: '.$data['patient_name'],0,1);
$pdf->Cell(0,10,'Medicine: '.$data['medicine_name'],0,1);
$pdf->Cell(0,10,'Quantity: '.$data['quantity'],0,1);
$pdf->Cell(0,10,'Unit Price: $'.$data['price'],0,1);
$pdf->Cell(0,10,'Total: $'.number_format($data['total_amount'],2),0,1);

$pdf->Ln(10);
$pdf->Cell(0,10,'Thank you for choosing our hospital.',0,1,'C');

$pdf->Output();
