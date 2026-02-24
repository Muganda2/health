<?php
require_once '../app/config/database.php';

$db = (new Database())->connect();

$stmt = $db->query("
    SELECT 
        doc.doctor_id,
        u.full_name,
        u.email,
        doc.specialization,
        doc.created_at
    FROM doctors doc
    JOIN users u ON doc.user_id = u.id
    ORDER BY doc.doctor_id DESC
");

$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Doctors Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Doctors List</h3>
        <div>
            <a href="add_doctor.php" class="btn btn-success">
                + Add Doctor
            </a>
            <a href="../dashboard/index.php" class="btn btn-secondary">
                Back to Dashboard
            </a>
        </div>
    </div>

    <table class="table table-bordered table-striped table-hover">
        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Specialization</th>
                <th>Created</th>
                <th width="180">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($doctors) > 0): ?>
                <?php foreach ($doctors as $doc): ?>
                    <tr>
                        <td><?= $doc['doctor_id'] ?></td>
                        <td><?= htmlspecialchars($doc['full_name']) ?></td>
                        <td><?= htmlspecialchars($doc['email']) ?></td>
                        <td><?= htmlspecialchars($doc['specialization']) ?></td>
                        <td><?= $doc['created_at'] ?></td>
                        <td>
                            <a href="edit_doctor.php?id=<?= $doc['doctor_id'] ?>" 
                               class="btn btn-sm btn-warning">
                                Edit
                            </a>

                            <a href="delete_doctor.php?id=<?= $doc['doctor_id'] ?>" 
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Are you sure you want to delete this doctor?');">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">
                        No doctors found.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>

</body>
</html>
