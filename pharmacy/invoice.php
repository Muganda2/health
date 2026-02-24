<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$invoice_id = $_GET['invoice_id'] ?? null;
if (!$invoice_id) die("Invoice ID required.");

$stmt = $db->prepare("
    SELECT pi.*, p.full_name
    FROM pharmacy_invoices pi
    JOIN patients p ON pi.patient_id = p.patient_id
    WHERE pi.invoice_id = :id
");
$stmt->execute([':id' => $invoice_id]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) die("Invoice not found.");

// ✅ SAFE fallback values
$status = $invoice['status'] ?? 'Unpaid';
$receipt_no = $invoice['receipt_no'] 
              ?? 'INV-' . str_pad($invoice['invoice_id'], 6, '0', STR_PAD_LEFT);

$stmt = $db->prepare("
    SELECT ii.*, m.name AS medicine_name
    FROM pharmacy_invoice_items ii
    JOIN medicines m ON ii.medicine_id = m.medicine_id
    WHERE ii.invoice_id = :id
");
$stmt->execute([':id' => $invoice_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<title>Invoice <?= htmlspecialchars($receipt_no) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-4" id="printArea">

<h4>Pharmacy Invoice</h4>

<p><strong>Receipt:</strong> <?= htmlspecialchars($receipt_no) ?></p>

<p><strong>Patient:</strong> <?= htmlspecialchars($invoice['full_name']) ?></p>

<p>
<strong>Status:</strong>
<span class="badge <?= $status === 'Paid' ? 'bg-success' : 'bg-danger' ?>">
<?= htmlspecialchars($status) ?>
</span>
</p>

<table class="table table-bordered">
<thead class="table-primary">
<tr>
<th>Medicine</th>
<th>Qty</th>
<th>Price</th>
<th>Total</th>
</tr>
</thead>
<tbody>
<?php if ($items): ?>
<?php foreach ($items as $i): ?>
<tr>
<td><?= htmlspecialchars($i['medicine_name']) ?></td>
<td><?= (int)$i['quantity'] ?></td>
<td><?= number_format($i['price'],2) ?></td>
<td><?= number_format($i['total'],2) ?></td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr>
<td colspan="4" class="text-center">No items found.</td>
</tr>
<?php endif; ?>
</tbody>
</table>

<h5 class="text-end">
TOTAL: KES <?= number_format($invoice['total_amount'],2) ?>
</h5>

</div>

<div class="mt-3">

<?php if ($status !== 'Paid'): ?>
<form method="POST" action="mark_paid.php" class="d-inline">
<input type="hidden" name="invoice_id" value="<?= $invoice_id ?>">
<button class="btn btn-success btn-sm">Mark as Paid</button>
</form>
<?php endif; ?>

<button onclick="window.print()" class="btn btn-primary btn-sm">Print / PDF</button>
<a href="index.php?patient_id=<?= $invoice['patient_id'] ?>" 
   class="btn btn-secondary btn-sm">Back</a>

</div>

</body>
</html>
