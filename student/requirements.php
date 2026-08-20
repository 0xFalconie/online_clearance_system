<?php
include '../includes/auth_student.php';
include '../config/db.php';
include '../includes/functions.php';

$student_id = $_SESSION['user_id'];
$graduation_session = $_SESSION['graduation_session'];

$request_query = mysqli_query($conn, "
    SELECT * FROM clearance_requests
    WHERE student_id = '$student_id' AND graduation_session = '$graduation_session'
    LIMIT 1
");

$request = mysqli_fetch_assoc($request_query);

if (!$request) {
    set_message('warning', 'Please initiate your clearance first before uploading requirements.');
    redirect('clearance.php');
}

$clearance_request_id = $request['id'];

/*
|--------------------------------------------------------------------------
| HANDLE FILE UPLOAD
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_requirement'])) {
    $requirement_id = intval($_POST['requirement_id']);
    $document_title = clean_input($_POST['document_title']);
    $payment_reference_no = clean_input($_POST['payment_reference_no'] ?? '');
    $student_note = clean_input($_POST['student_note'] ?? '');

    $errors = [];

    if (empty($requirement_id) || empty($document_title)) {
        $errors[] = "Requirement and document title are required.";
    }

    // Validate requirement
    $requirement_query = mysqli_query($conn, "
        SELECT cr.*, cu.unit_name
        FROM clearance_requirements cr
        JOIN clearance_units cu ON cr.unit_id = cu.id
        WHERE cr.id = '$requirement_id' AND cr.graduation_session = '$graduation_session'
        LIMIT 1
    ");

    if (!$requirement_query || mysqli_num_rows($requirement_query) === 0) {
        $errors[] = "Invalid requirement selected.";
    } else {
        $requirement = mysqli_fetch_assoc($requirement_query);

        if ((int)$requirement['requires_reference_no'] === 1 && empty($payment_reference_no)) {
            $errors[] = "Payment/reference number is required for this requirement.";
        }

        if ((int)$requirement['requires_upload'] === 1) {
            if (!isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== 0) {
                $errors[] = "Please upload the required document file.";
            }
        }
    }

    $file_path_for_db = null;

    if (empty($errors) && isset($_FILES['document_file']) && $_FILES['document_file']['error'] === 0) {
        $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
        $original_name = $_FILES['document_file']['name'];
        $tmp_name = $_FILES['document_file']['tmp_name'];
        $file_size = $_FILES['document_file']['size'];

        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

        if (!in_array($extension, $allowed_extensions)) {
            $errors[] = "Only PDF, JPG, JPEG, and PNG files are allowed.";
        }

        if ($file_size > 5 * 1024 * 1024) {
            $errors[] = "File size must not exceed 5MB.";
        }

        if (empty($errors)) {
            $new_file_name = 'req_' . $student_id . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $extension;
            $upload_dir = '../uploads/clearance_docs/';
            $full_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($tmp_name, $full_path)) {
                $file_path_for_db = 'uploads/clearance_docs/' . $new_file_name;
            } else {
                $errors[] = "Unable to upload file. Please try again.";
            }
        }
    } elseif (empty($errors)) {
        // Optional upload case
        $file_path_for_db = '';
    }

    if (empty($errors)) {
        $document_title_safe = mysqli_real_escape_string($conn, $document_title);
        $payment_reference_no_safe = mysqli_real_escape_string($conn, $payment_reference_no);
        $student_note_safe = mysqli_real_escape_string($conn, $student_note);
        $file_path_safe = mysqli_real_escape_string($conn, $file_path_for_db);

        $insert = mysqli_query($conn, "
            INSERT INTO student_requirement_submissions (
                student_id,
                clearance_request_id,
                requirement_id,
                document_title,
                payment_reference_no,
                file_path,
                student_note
            ) VALUES (
                '$student_id',
                '$clearance_request_id',
                '$requirement_id',
                '$document_title_safe',
                " . (!empty($payment_reference_no_safe) ? "'$payment_reference_no_safe'" : "NULL") . ",
                " . ($file_path_safe !== '' ? "'$file_path_safe'" : "NULL") . ",
                " . (!empty($student_note_safe) ? "'$student_note_safe'" : "NULL") . "
            )
        ");

        if ($insert) {
            log_activity($conn, $student_id, "Uploaded requirement submission for requirement ID $requirement_id");
            set_message('success', 'Requirement submission uploaded successfully.');
        } else {
            set_message('danger', 'Database error: ' . mysqli_error($conn));
        }

        redirect('requirements.php');
    } else {
        $_SESSION['upload_errors'] = $errors;
        redirect('requirements.php');
    }
}

/*
|--------------------------------------------------------------------------
| LOAD REQUIREMENTS AND SUBMISSIONS
|--------------------------------------------------------------------------
*/
$requirements = mysqli_query($conn, "
    SELECT cr.*, cu.unit_name
    FROM clearance_requirements cr
    JOIN clearance_units cu ON cr.unit_id = cu.id
    WHERE cr.graduation_session = '$graduation_session'
    ORDER BY cu.unit_name ASC, cr.requirement_title ASC
");

$submissions = mysqli_query($conn, "
    SELECT srs.*, cr.requirement_title, cu.unit_name
    FROM student_requirement_submissions srs
    JOIN clearance_requirements cr ON srs.requirement_id = cr.id
    JOIN clearance_units cu ON cr.unit_id = cu.id
    WHERE srs.student_id = '$student_id' AND srs.clearance_request_id = '$clearance_request_id'
    ORDER BY srs.submitted_at DESC
");

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Requirements & Uploads</h2>
        <p class="text-muted mb-0">Submit supporting documents for your clearance requirements</p>
    </div>
    <a href="clearance.php" class="btn btn-outline-dark">Back to Clearance</a>
</div>

<?php display_message(); ?>

<?php
if (isset($_SESSION['upload_errors']) && !empty($_SESSION['upload_errors'])) {
    echo "<div class='alert alert-danger'><ul class='mb-0'>";
    foreach ($_SESSION['upload_errors'] as $error) {
        echo "<li>" . htmlspecialchars($error) . "</li>";
    }
    echo "</ul></div>";
    unset($_SESSION['upload_errors']);
}
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Session Requirements</h5>

                <?php if ($requirements && mysqli_num_rows($requirements) > 0): ?>
                    <?php
                    $current_unit = '';
                    mysqli_data_seek($requirements, 0);
                    while ($row = mysqli_fetch_assoc($requirements)):
                        if ($current_unit !== $row['unit_name']):
                            if ($current_unit !== '') echo "</div>";
                            $current_unit = $row['unit_name'];
                            echo "<div class='mb-4'>";
                            echo "<h6 class='fw-bold border-bottom pb-2 mb-3'>" . htmlspecialchars($current_unit) . "</h6>";
                        endif;
                    ?>
                        <div class="border rounded-4 p-3 mb-3 bg-light-subtle">
                            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                <div>
                                    <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($row['requirement_title']); ?></h6>
                                    <p class="text-muted mb-2"><?php echo htmlspecialchars($row['description']); ?></p>

                                    <div class="small text-muted">
                                        <span class="me-3">
                                            Upload:
                                            <strong><?php echo $row['requires_upload'] ? 'Required' : 'Optional'; ?></strong>
                                        </span>
                                        <span class="me-3">
                                            Ref No:
                                            <strong><?php echo $row['requires_reference_no'] ? 'Required' : 'Optional'; ?></strong>
                                        </span>
                                        <span>
                                            Mandatory:
                                            <strong><?php echo $row['is_mandatory'] ? 'Yes' : 'No'; ?></strong>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <form method="POST" enctype="multipart/form-data" class="mt-3">
                                <input type="hidden" name="requirement_id" value="<?php echo $row['id']; ?>">

                                <div class="mb-3">
                                    <label class="form-label">Document Title</label>
                                    <input type="text" name="document_title" class="form-control" placeholder="e.g. School Fees Receipt 1" required>
                                </div>

                                <?php if ((int)$row['requires_reference_no'] === 1): ?>
                                    <div class="mb-3">
                                        <label class="form-label">Payment/Reference Number</label>
                                        <input type="text" name="payment_reference_no" class="form-control" placeholder="Enter payment or reference number" required>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-3">
                                        <label class="form-label">Payment/Reference Number (Optional)</label>
                                        <input type="text" name="payment_reference_no" class="form-control" placeholder="Optional">
                                    </div>
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label">
                                        <?php echo (int)$row['requires_upload'] === 1 ? 'Upload Document' : 'Upload Supporting Document (Optional)'; ?>
                                    </label>
                                    <input type="file" name="document_file" class="form-control" <?php echo (int)$row['requires_upload'] === 1 ? 'required' : ''; ?>>
                                    <small class="text-muted">Allowed: PDF, JPG, JPEG, PNG. Max: 5MB.</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Note (Optional)</label>
                                    <textarea name="student_note" class="form-control" rows="3" placeholder="Any extra explanation for the officer"></textarea>
                                </div>

                                <button type="submit" name="submit_requirement" class="btn btn-primary">
                                    Submit Requirement
                                </button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No clearance requirements have been published for your session yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">My Submitted Documents</h5>

                <?php if ($submissions && mysqli_num_rows($submissions) > 0): ?>
                    <?php while ($submission = mysqli_fetch_assoc($submissions)): ?>
                        <div class="border rounded-4 p-3 mb-3">
                            <div class="small text-muted mb-1">
                                <?php echo htmlspecialchars($submission['unit_name']); ?>
                            </div>
                            <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($submission['document_title']); ?></h6>
                            <div class="mb-1">
                                <strong>Requirement:</strong> <?php echo htmlspecialchars($submission['requirement_title']); ?>
                            </div>

                            <?php if (!empty($submission['payment_reference_no'])): ?>
                                <div class="mb-1">
                                    <strong>Reference No:</strong> <?php echo htmlspecialchars($submission['payment_reference_no']); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($submission['student_note'])): ?>
                                <div class="mb-1">
                                    <strong>Note:</strong> <?php echo htmlspecialchars($submission['student_note']); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($submission['file_path'])): ?>
                                <div class="mb-1">
                                    <a href="/online_clearance_system/<?php echo htmlspecialchars($submission['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        View File
                                    </a>
                                </div>
                            <?php endif; ?>

                            <small class="text-muted">
                                Submitted on <?php echo date('d M Y, h:i A', strtotime($submission['submitted_at'])); ?>
                            </small>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted mb-0">You have not uploaded any requirement documents yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>