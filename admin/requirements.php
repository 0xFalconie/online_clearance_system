<?php
include '../includes/auth_admin.php';
include '../config/db.php';
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_requirement'])) {
    $graduation_session = clean_input($_POST['graduation_session']);
    $unit_id = intval($_POST['unit_id']);
    $requirement_title = clean_input($_POST['requirement_title']);
    $description = clean_input($_POST['description']);
    $requires_upload = isset($_POST['requires_upload']) ? 1 : 0;
    $requires_reference_no = isset($_POST['requires_reference_no']) ? 1 : 0;
    $is_mandatory = isset($_POST['is_mandatory']) ? 1 : 0;

    if (empty($graduation_session) || empty($unit_id) || empty($requirement_title)) {
        set_message('danger', 'Session, unit and requirement title are required.');
        redirect('requirements.php');
    }

    $session_safe = mysqli_real_escape_string($conn, $graduation_session);
    $title_safe = mysqli_real_escape_string($conn, $requirement_title);
    $description_safe = mysqli_real_escape_string($conn, $description);

    $insert = mysqli_query($conn, "
        INSERT INTO clearance_requirements (
            graduation_session, unit_id, requirement_title, description,
            requires_upload, requires_reference_no, is_mandatory
        ) VALUES (
            '$session_safe', '$unit_id', '$title_safe', '$description_safe',
            '$requires_upload', '$requires_reference_no', '$is_mandatory'
        )
    ");

    if ($insert) {
        log_activity($conn, $_SESSION['user_id'], "Added clearance requirement: $requirement_title");
        set_message('success', 'Requirement added successfully.');
    } else {
        set_message('danger', 'Unable to add requirement.');
    }

    redirect('requirements.php');
}

$units = mysqli_query($conn, "SELECT * FROM clearance_units ORDER BY unit_name ASC");

$requirements = mysqli_query($conn, "
    SELECT cr.*, cu.unit_name
    FROM clearance_requirements cr
    JOIN clearance_units cu ON cr.unit_id = cu.id
    ORDER BY cr.graduation_session DESC, cu.unit_name ASC, cr.requirement_title ASC
");

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Clearance Requirements</h2>
        <p class="text-muted mb-0">Define requirements per unit and graduation session</p>
    </div>
</div>

<?php display_message(); ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add Requirement</h5>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Graduation Session</label>
                        <input type="text" name="graduation_session" class="form-control" placeholder="e.g. 2025/2026" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Unit</label>
                        <select name="unit_id" class="form-select" required>
                            <option value="">Select Unit</option>
                            <?php while ($unit = mysqli_fetch_assoc($units)): ?>
                                <option value="<?php echo $unit['id']; ?>">
                                    <?php echo htmlspecialchars($unit['unit_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Requirement Title</label>
                        <input type="text" name="requirement_title" class="form-control" required placeholder="e.g. School Fees Receipt">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4" placeholder="Optional explanation for staff and students"></textarea>
                    </div>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="requires_upload" id="requires_upload">
                        <label class="form-check-label" for="requires_upload">Requires document upload</label>
                    </div>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="requires_reference_no" id="requires_reference_no">
                        <label class="form-check-label" for="requires_reference_no">Requires payment/reference number</label>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_mandatory" id="is_mandatory" checked>
                        <label class="form-check-label" for="is_mandatory">Mandatory requirement</label>
                    </div>

                    <button type="submit" name="add_requirement" class="btn btn-primary w-100">Add Requirement</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Requirement List</h5>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Session</th>
                                <th>Unit</th>
                                <th>Requirement</th>
                                <th>Upload</th>
                                <th>Ref No</th>
                                <th>Mandatory</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($requirements && mysqli_num_rows($requirements) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($requirements)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['graduation_session']); ?></td>
                                        <td><?php echo htmlspecialchars($row['unit_name']); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['requirement_title']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($row['description']); ?></small>
                                        </td>
                                        <td><?php echo $row['requires_upload'] ? 'Yes' : 'No'; ?></td>
                                        <td><?php echo $row['requires_reference_no'] ? 'Yes' : 'No'; ?></td>
                                        <td><?php echo $row['is_mandatory'] ? 'Yes' : 'No'; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No requirements added yet.</td>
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