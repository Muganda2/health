<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

// Fetch all medicines
try {
    $stmt = $db->query("SELECT * FROM medicines ORDER BY medicine_id DESC");
    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error fetching medicines: " . $e->getMessage();
    $medicines = [];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pharmacy - Medicines</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h3 class="mb-4">Medicines Management</h3>

    <!-- Top Buttons -->
    <div class="mb-3">
        <a href="add_medicine.php" class="btn btn-primary">+ Add Medicine</a>
        <a href="../dashboard/index.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if(!empty($medicines)): ?>
    <table class="table table-bordered table-striped table-hover">
        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Stock</th>
                <th>Price (KES)</th>
                <th>Expiry Date</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($medicines as $med): ?>
            <tr>
                <td><?= $med['medicine_id'] ?></td>
                <td><?= htmlspecialchars($med['name']) ?></td>
                <td><?= htmlspecialchars($med['description']) ?></td>
                <td><?= $med['stock'] ?></td>
                <td><?= number_format($med['price'], 2) ?></td>
                <td><?= $med['expiry_date'] ?></td>
                <td><?= $med['created_at'] ?></td>
                <td>
                    <a href="edit_medicine.php?id=<?= $med['medicine_id'] ?>" class="btn btn-sm btn-warning mb-1">Edit</a>
                    <a href="delete_medicine.php?id=<?= $med['medicine_id'] ?>" 
                       class="btn btn-sm btn-danger mb-1" 
                       onclick="return confirm('Are you sure you want to delete this medicine?');">
                       Delete
                    </a>
                    <a href="dispense_medicine.php?id=<?= $med['medicine_id'] ?>" 
                       class="btn btn-sm btn-info mb-1">Dispense</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="alert alert-info">
        No medicines found. Click "Add Medicine" to create one.
    </div>
    <?php endif; ?>
</div>

</body>
</html>
