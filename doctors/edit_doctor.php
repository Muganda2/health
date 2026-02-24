<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';
$db = (new Database())->connect();

if($_SERVER['REQUEST_METHOD'] === 'GET'){
    $id = $_GET['doctor_id'];

    $stmt = $db->prepare("
        SELECT doc.doctor_id, u.full_name, u.email, doc.department, u.id as user_id
        FROM doctors doc
        JOIN users u ON doc.user_id = u.id
        WHERE doc.doctor_id=:id
    ");
    $stmt->execute([':id'=>$id]);
    $d = $stmt->fetch(PDO::FETCH_ASSOC);
    ?>

    <form id="editDoctorForm">
        <div class="modal-header">
            <h5 class="modal-title">Edit Doctor</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="doctor_id" value="<?= $d['doctor_id'] ?>">
            <input type="hidden" name="user_id" value="<?= $d['user_id'] ?>">

            <div class="mb-2">
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($d['full_name']) ?>" class="form-control" required>
            </div>
            <div class="mb-2">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($d['email']) ?>" class="form-control" required>
            </div>
            <div class="mb-2">
                <label>Password (leave blank to keep unchanged)</label>
                <input type="password" name="password" class="form-control">
            </div>
            <div class="mb-2">
                <label>Department</label>
                <input type="text" name="department" value="<?= htmlspecialchars($d['department']) ?>" class="form-control" required>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-success">Update Doctor</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
    </form>

    <script>
    $('#editDoctorForm').submit(function(e){
        e.preventDefault();
        $.ajax({
            url: 'edit_doctor.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res){
                alert(res);
                location.reload();
            }
        });
    });
    </script>

<?php
} else {
    // Update user
    $stmt = $db->prepare("UPDATE users SET full_name=:name, email=:email ".(!empty($_POST['password'])?", password=:pass":"")." WHERE id=:uid");
    $params = [
        ':name'=>$_POST['full_name'],
        ':email'=>$_POST['email'],
        ':uid'=>$_POST['user_id']
    ];
    if(!empty($_POST['password'])){
        $params[':pass'] = password_hash($_POST['password'], PASSWORD_BCRYPT);
    }
    $stmt->execute($params);

    // Update doctor
    $stmt2 = $db->prepare("UPDATE doctors SET department=:dept WHERE doctor_id=:did");
    $stmt2->execute([
        ':dept'=>$_POST['department'],
        ':did'=>$_POST['doctor_id']
    ]);

    echo "Doctor updated successfully!";
}
?>
