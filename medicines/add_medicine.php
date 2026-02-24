<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $stmt = $db->prepare("INSERT INTO medicines (name, description, stock, price, expiry_date)
                          VALUES (:name,:desc,:stock,:price,:expiry)");

    $stmt->execute([
        ':name'=>$_POST['name'],
        ':desc'=>$_POST['description'],
        ':stock'=>$_POST['stock'],
        ':price'=>$_POST['price'],
        ':expiry'=>$_POST['expiry_date']
    ]);

    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Medicine</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h3>Add New Medicine</h3>
    <form method="POST" class="mt-3">
        <div class="mb-3">
            <label>Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Description</label>
            <textarea name="description" class="form-control"></textarea>
        </div>
        <div class="mb-3">
            <label>Stock</label>
            <input type="number" name="stock" class="form-control" min="0" required>
        </div>
        <div class="mb-3">
            <label>Price (KES)</label>
            <input type="number" step="0.01" name="price" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control">
        </div>
        <button type="submit" class="btn btn-success">Save Medicine</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
