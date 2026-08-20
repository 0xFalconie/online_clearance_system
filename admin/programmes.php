<?php
include '../includes/auth_admin.php';
include '../config/db.php';
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_programme'])) {
    $faculty_id = intval($_POST['faculty_id']);
    $department_id = intval($_POST['department_id']);
    $programme_name = clean_input($_POST['programme_name']);
    $graduating_level = clean_input($_POST['graduating_level']);

    if (empty($faculty_id) || empty($department_id) || empty($programme_name) || empty($graduating_level)) {
        set_message('danger', 'All fields are required.');
        redirect('programmes.php');
    }

    $programme_name_safe = mysqli_real_escape_string($conn, $programme_name);
    $graduating_level_safe = mysqli_real_escape_string($conn, $graduating_level);

    $check = mysqli_query($conn, "
        SELECT id FROM programmes
        WHERE department_id = '$department_id'
        AND programme_name = '$programme_name_safe'
    ");

    if (mysqli_num_rows($check) > 0) {
        set_message('warning', 'Programme already exists under this department.');
        redirect('programmes.php');
    }

    $insert = mysqli_query($conn, "
        INSERT INTO programmes (faculty_id, department_id, programme_name, graduating_level)
        VALUES ('$faculty_id', '$department_id', '$programme_name_safe', '$graduating_level_safe')
    ");

    if ($insert) {
        log_activity($conn, $_SESSION['user_id'], "Added programme: $programme_name");
        set_message('success', 'Programme added successfully.');
    } else {
        set_message('danger', 'Unable to add programme.');
    }

    redirect('programmes.php');
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    $delete = mysqli_query($conn, "DELETE FROM programmes WHERE id = '$id'");

    if ($delete) {
        log_activity($conn, $_SESSION['user_id'], "Deleted programme ID: $id");
        set_message('success', 'Programme deleted successfully.');
    } else {
        set_message('danger', 'Unable to delete programme.');
    }

    redirect('programmes.php');
}

$faculties = mysqli_query($conn, "SELECT * FROM faculties ORDER BY faculty_name ASC");
$departments = mysqli_query($conn, "SELECT * FROM departments ORDER BY department_name ASC");

$programmes = mysqli_query($conn, "
    SELECT p.*, f.faculty_name, d.department_name
    FROM programmes p
    JOIN faculties f ON p.faculty_id = f.id
    JOIN departments d ON p.department_id = d.id
    ORDER BY f.faculty_name ASC, d.department_name ASC, p.programme_name ASC
");

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Programme Management</h2>
        <p class="text-muted mb-0">Add programmes under departments</p>
    </div>
</div>

<?php display_message(); ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add Programme</h5>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Faculty</label>
                        <select name="faculty_id" class="form-select" required>
                            <option value="">Select Faculty</option>
                            <?php while ($faculty = mysqli_fetch_assoc($faculties)): ?>
                                <option value="<?php echo $faculty['id']; ?>">
                                    <?php echo htmlspecialchars($faculty['faculty_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select" required>
                            <option value="">Select Department</option>
                            <?php while ($dept = mysqli_fetch_assoc($departments)): ?>
                                <option value="<?php echo $dept['id']; ?>">
                                    <?php echo htmlspecialchars($dept['department_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Programme Name</label>
                        <input type="text" name="programme_name" class="form-control" required placeholder="e.g. B.Sc Computer Science">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Graduating Level</label>
                        <select name="graduating_level" class="form-select" required>
                            <option value="">Select Graduating Level</option>
                            <option value="400 Level">400 Level</option>
                            <option value="500 Level">500 Level</option>
                            <option value="600 Level">600 Level</option>
                        </select>
                    </div>

                    <button type="submit" name="add_programme" class="btn btn-primary w-100">Add Programme</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Programme List</h5>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>S/N</th>
                                <th>Programme</th>
                                <th>Department</th>
                                <th>Faculty</th>
                                <th>Grad. Level</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($programmes) > 0): ?>
                                <?php $sn = 1; ?>
                                <?php while ($row = mysqli_fetch_assoc($programmes)): ?>
                                    <tr>
                                        <td><?php echo $sn++; ?></td>
                                        <td><?php echo htmlspecialchars($row['programme_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['department_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['faculty_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['graduating_level']); ?></td>
                                        <td>
                                            <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger"
                                               onclick="return confirm('Delete this programme?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No programmes added yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>