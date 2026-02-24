<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../app/config/database.php';

$db = (new Database())->connect();

if($_SERVER['REQUEST_METHOD'] === 'GET'){
    $id = $_GET['patient_id'];
    $stmt = $db->prepare("SELECT * FROM patients WHERE patient_id = :id");
    $stmt->bindParam(":id", $id);
    $stmt->execute();
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    ?>

    <form id="editPatientForm">
        <div class="modal-header">
            <h5 class="modal-title">Edit Patient</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="patient_id" value="<?= $p['patient_id'] ?>">
          <div class="mb-2">
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?= htmlspecialchars($p['full_name']) ?>" class="form-control" required>
          </div>
          <div class="mb-2">
            <label>Gender</label>
            <select name="gender" class="form-control" required>
              <option <?= $p['gender']=='Male'?'selected':'' ?>>Male</option>
              <option <?= $p['gender']=='Female'?'selected':'' ?>>Female</option>
              <option <?= $p['gender']=='Other'?'selected':'' ?>>Other</option>
            </select>
          </div>
          <div class="mb-2">
            <label>Date of Birth</label>
            <input type="date" name="date_of_birth" value="<?= $p['date_of_birth'] ?>" class="form-control" required>
          </div>
          <div class="mb-2">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= $p['phone'] ?>" class="form-control">
          </div>
          <div class="mb-2">
            <label>Address</label>
            <textarea name="address" class="form-control"><?= $p['address'] ?></textarea>
          </div>
          <div class="mb-2">
            <label>Blood Group</label>
            <input type="text" name="blood_group" value="<?= $p['blood_group'] ?>" class="form-control">
          </div>
          <div class="mb-2">
            <label>Allergies</label>
            <textarea name="allergies" class="form-control"><?= $p['allergies'] ?></textarea>
          </div>
          <div class="mb-2">
            <label>Insurance Provider</label>
            <input type="text" name="insurance_provider" value="<?= $p['insurance_provider'] ?>" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-success">Update Patient</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
    </form>

    <script>
    $('#editPatientForm').submit(function(e){
        e.preventDefault();
        $.ajax({
            url: 'edit_patient.php',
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
    // POST - update patient
    $stmt = $db->prepare("UPDATE patients SET
        full_name=:full_name, gender=:gender, date_of_birth=:dob, phone=:phone,
        address=:address, blood_group=:blood_group, allergies=:allergies, insurance_provider=:insurance
        WHERE patient_id=:id");

    $stmt->execute([
        ':full_name'=>$_POST['full_name'],
        ':gender'=>$_POST['gender'],
        ':dob'=>$_POST['date_of_birth'],
        ':phone'=>$_POST['phone'],
        ':address'=>$_POST['address'],
        ':blood_group'=>$_POST['blood_group'],
        ':allergies'=>$_POST['allergies'],
        ':insurance'=>$_POST['insurance_provider'],
        ':id'=>$_POST['patient_id']
    ]);

    echo "Patient updated successfully!";
}
?>
