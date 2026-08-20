<?php
include '../includes/auth_admin.php';
include '../config/db.php';
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_faculty'])) {
    $faculty_name = clean_input($_POST['faculty_name']);

    if (empty($faculty_name)) {
        set_message('danger', 'Faculty name is required.');
        redirect('faculties.php');
    }

    $faculty_name_safe = mysqli_real_escape_string($conn, $faculty_name);

    $check = mysqli_query($conn, "SELECT id FROM faculties WHERE faculty_name = '$faculty_name_safe'");
    if (mysqli_num_rows($check) > 0) {
        set_message('warning', 'Faculty already exists.');
        redirect('faculties.php');
    }

    $insert = mysqli_query($conn, "INSERT INTO faculties (faculty_name) VALUES ('$faculty_name_safe')");

    if ($insert) {
        log_activity($conn, $_SESSION['user_id'], "Added faculty: $faculty_name");
        set_message('success', 'Faculty added successfully.');
    } else {
        set_message('danger', 'Unable to add faculty.');
    }

    redirect('faculties.php');
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    $delete = mysqli_query($conn, "DELETE FROM faculties WHERE id = '$id'");

    if ($delete) {
        log_activity($conn, $_SESSION['user_id'], "Deleted faculty ID: $id");
        set_message('success', 'Faculty deleted successfully.');
    } else {
        set_message('danger', 'Unable to delete faculty.');
    }

    redirect('faculties.php');
}

$faculties = mysqli_query($conn, "SELECT * FROM faculties ORDER BY faculty_name ASC");

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Faculty Management</h2>
        <p class="text-muted mb-0">Create and manage faculties</p>
    </div>
</div>

<?php display_message(); ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add Faculty</h5>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Faculty Name</label>
                        <input type="text" name="faculty_name" class="form-control" required>
                    </div>

                    <button type="submit" name="add_faculty" class="btn btn-primary w-100">Add Faculty</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Faculty List</h5>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>S/N</th>
                                <th>Faculty Name</th>
                                <th>Date Added</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($faculties) > 0): ?>
                                <?php $sn = 1; ?>
                                <?php while ($row = mysqli_fetch_assoc($faculties)): ?>
                                    <tr>
                                        <td><?php echo $sn++; ?></td>
                                        <td><?php echo htmlspecialchars($row['faculty_name']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                        <td>
                                            <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger"
                                               onclick="return confirm('Delete this faculty?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No faculties added yet.</td>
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