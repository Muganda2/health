<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

$revenues = $db->query("
    SELECT DATE(created_at) as date, SUM(total_amount) as total
    FROM pharmacy_invoices
    GROUP BY DATE(created_at)
    ORDER BY date DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pharmacy Revenue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">

<h3>Pharmacy Revenue</h3>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Date</th>
            <th>Total Revenue</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($revenues as $r): ?>
        <tr>
            <td><?= $r['date'] ?></td>
            <td>$<?= number_format($r['total'],2) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>
