<?php
include '../includes/auth_admin.php';
include '../config/db.php';
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_department'])) {
    $faculty_id = intval($_POST['faculty_id']);
    $department_name = clean_input($_POST['department_name']);

    if (empty($faculty_id) || empty($department_name)) {
        set_message('danger', 'Faculty and department name are required.');
        redirect('departments.php');
    }

    $department_name_safe = mysqli_real_escape_string($conn, $department_name);

    $check = mysqli_query($conn, "SELECT id FROM departments WHERE faculty_id = '$faculty_id' AND department_name = '$department_name_safe'");
    if (mysqli_num_rows($check) > 0) {
        set_message('warning', 'Department already exists under this faculty.');
        redirect('departments.php');
    }

    $insert = mysqli_query($conn, "INSERT INTO departments (faculty_id, department_name) VALUES ('$faculty_id', '$department_name_safe')");

    if ($insert) {
        log_activity($conn, $_SESSION['user_id'], "Added department: $department_name");
        set_message('success', 'Department added successfully.');
    } else {
        set_message('danger', 'Unable to add department.');
    }

    redirect('departments.php');
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    $delete = mysqli_query($conn, "DELETE FROM departments WHERE id = '$id'");

    if ($delete) {
        log_activity($conn, $_SESSION['user_id'], "Deleted department ID: $id");
        set_message('success', 'Department deleted successfully.');
    } else {
        set_message('danger', 'Unable to delete department.');
    }

    redirect('departments.php');
}

$faculties = mysqli_query($conn, "SELECT * FROM faculties ORDER BY faculty_name ASC");

$departments = mysqli_query($conn, "
    SELECT d.*, f.faculty_name
    FROM departments d
    JOIN faculties f ON d.faculty_id = f.id
    ORDER BY f.faculty_name ASC, d.department_name ASC
");

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Department Management</h2>
        <p class="text-muted mb-0">Add departments under faculties</p>
    </div>
</div>

<?php display_message(); ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add Department</h5>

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
                        <label class="form-label">Department Name</label>
                        <input type="text" name="department_name" class="form-control" required>
                    </div>

                    <button type="submit" name="add_department" class="btn btn-primary w-100">Add Department</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Department List</h5>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>S/N</th>
                                <th>Department</th>
                                <th>Faculty</th>
                                <th>Date Added</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($departments) > 0): ?>
                                <?php $sn = 1; ?>
                                <?php while ($row = mysqli_fetch_assoc($departments)): ?>
                                    <tr>
                                        <td><?php echo $sn++; ?></td>
                                        <td><?php echo htmlspecialchars($row['department_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['faculty_name']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                        <td>
                                            <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger"
                                               onclick="return confirm('Delete this department?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No departments added yet.</td>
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