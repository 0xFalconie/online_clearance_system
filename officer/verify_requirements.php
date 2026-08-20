<?php
include '../includes/auth_officer.php';
include '../config/db.php';
include '../includes/functions.php';

$approval_id = intval($_GET['id'] ?? 0);
$officer_id = $_SESSION['user_id'];
$unit_name = mysqli_real_escape_string($conn, $_SESSION['department_unit']);

$unit_query = mysqli_query($conn, "SELECT id, unit_name FROM clearance_units WHERE unit_name = '$unit_name' LIMIT 1");
$unit = mysqli_fetch_assoc($unit_query);
$unit_id = $unit['id'] ?? 0;

if ($approval_id <= 0 || $unit_id <= 0) {
    set_message('danger', 'Invalid approval record.');
    redirect('requests.php');
}

/*
|--------------------------------------------------------------------------
| LOAD APPROVAL + STUDENT REQUEST
|--------------------------------------------------------------------------
*/
$approval_query = mysqli_query($conn, "
    SELECT
        ca.*,
        cr.id AS request_id,
        cr.graduation_session,
        cr.library_no,
        cr.overall_status,
        u.full_name,
        u.email,
        u.matric_no,
        u.faculty,
        u.department,
        u.programme,
        u.graduating_level
    FROM clearance_approvals ca
    JOIN clearance_requests cr ON ca.clearance_request_id = cr.id
    JOIN users u ON cr.student_id = u.id
    WHERE ca.id = '$approval_id' AND ca.unit_id = '$unit_id'
    LIMIT 1
");

if (!$approval_query || mysqli_num_rows($approval_query) === 0) {
    set_message('danger', 'Request not found or access denied.');
    redirect('requests.php');
}

$approval = mysqli_fetch_assoc($approval_query);
$clearance_request_id = $approval['request_id'];
$graduation_session = $approval['graduation_session'];

/*
|--------------------------------------------------------------------------
| HANDLE CHECKLIST SUBMISSION
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_verification'])) {
    $posted_requirement_ids = $_POST['requirement_ids'] ?? [];
    $general_decision = clean_input($_POST['general_decision'] ?? '');
    $general_unit_remark = clean_input($_POST['general_unit_remark'] ?? '');

    if (empty($posted_requirement_ids)) {
        set_message('danger', 'No requirements found for verification.');
        redirect("verify_requirements.php?id=$approval_id");
    }

    foreach ($posted_requirement_ids as $req_id_raw) {
        $req_id = intval($req_id_raw);
        $is_satisfied = isset($_POST['is_satisfied'][$req_id]) ? 1 : 0;
        $remarks = clean_input($_POST['remarks'][$req_id] ?? '');
        $remarks_safe = mysqli_real_escape_string($conn, $remarks);

        // Check if verification already exists
        $existing = mysqli_query($conn, "
            SELECT id FROM requirement_verifications
            WHERE clearance_request_id = '$clearance_request_id' AND requirement_id = '$req_id'
            LIMIT 1
        ");

        if ($existing && mysqli_num_rows($existing) > 0) {
            mysqli_query($conn, "
                UPDATE requirement_verifications
                SET
                    officer_id = '$officer_id',
                    is_satisfied = '$is_satisfied',
                    remarks = '$remarks_safe',
                    verified_at = CURRENT_TIMESTAMP
                WHERE clearance_request_id = '$clearance_request_id' AND requirement_id = '$req_id'
            ");
        } else {
            mysqli_query($conn, "
                INSERT INTO requirement_verifications (
                    clearance_request_id,
                    requirement_id,
                    officer_id,
                    is_satisfied,
                    remarks,
                    verified_at
                ) VALUES (
                    '$clearance_request_id',
                    '$req_id',
                    '$officer_id',
                    '$is_satisfied',
                    '$remarks_safe',
                    CURRENT_TIMESTAMP
                )
            ");
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DETERMINE UNIT STATUS FROM CHECKLIST
    |--------------------------------------------------------------------------
    */
    $mandatory_requirements = mysqli_query($conn, "
        SELECT cr.id
        FROM clearance_requirements cr
        WHERE cr.unit_id = '$unit_id'
          AND cr.graduation_session = '$graduation_session'
          AND cr.is_mandatory = 1
    ");

    $all_mandatory_satisfied = true;
    $has_any_rejected_item = false;

    while ($req = mysqli_fetch_assoc($mandatory_requirements)) {
        $req_id = $req['id'];

        $verification = mysqli_query($conn, "
            SELECT is_satisfied
            FROM requirement_verifications
            WHERE clearance_request_id = '$clearance_request_id' AND requirement_id = '$req_id'
            LIMIT 1
        ");

        if (!$verification || mysqli_num_rows($verification) === 0) {
            $all_mandatory_satisfied = false;
            continue;
        }

        $ver = mysqli_fetch_assoc($verification);

        if ((int)$ver['is_satisfied'] !== 1) {
            $all_mandatory_satisfied = false;
            $has_any_rejected_item = true;
        }
    }

    $new_unit_status = 'pending';

    if ($all_mandatory_satisfied) {
        $new_unit_status = 'approved';
    } elseif ($general_decision === 'rejected' || $has_any_rejected_item) {
        $new_unit_status = 'rejected';
    } else {
        $new_unit_status = 'pending';
    }

    $general_unit_remark_safe = mysqli_real_escape_string($conn, $general_unit_remark);

    mysqli_query($conn, "
        UPDATE clearance_approvals
        SET
            status = '$new_unit_status',
            remarks = '$general_unit_remark_safe',
            officer_id = '$officer_id',
            updated_at = CURRENT_TIMESTAMP
        WHERE id = '$approval_id' AND unit_id = '$unit_id'
    ");

    log_activity(
        $conn,
        $officer_id,
        "Verified checklist for {$approval['matric_no']} in {$unit['unit_name']} unit. Final unit status: {$new_unit_status}"
    );

    set_message('success', 'Checklist verification saved successfully.');
    redirect("verify_requirements.php?id=$approval_id");
}

/*
|--------------------------------------------------------------------------
| LOAD REQUIREMENTS FOR THIS UNIT + EXISTING VERIFICATIONS + SUBMISSIONS
|--------------------------------------------------------------------------
*/
$requirements = mysqli_query($conn, "
    SELECT
        cr.*,
        rv.is_satisfied,
        rv.remarks AS verification_remarks,
        rv.verified_at
    FROM clearance_requirements cr
    LEFT JOIN requirement_verifications rv
        ON rv.requirement_id = cr.id
       AND rv.clearance_request_id = '$clearance_request_id'
    WHERE cr.unit_id = '$unit_id'
      AND cr.graduation_session = '$graduation_session'
    ORDER BY cr.requirement_title ASC
");

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Checklist Verification</h2>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($_SESSION['department_unit']); ?> Unit</p>
    </div>
    <a href="requests.php" class="btn btn-outline-dark">Back to Requests</a>
</div>

<?php display_message(); ?>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 rounded-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Student Information</h5>
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($approval['full_name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($approval['email']); ?></p>
                <p><strong>Matric Number:</strong> <?php echo htmlspecialchars($approval['matric_no']); ?></p>
                <p><strong>Faculty:</strong> <?php echo htmlspecialchars($approval['faculty']); ?></p>
                <p><strong>Department:</strong> <?php echo htmlspecialchars($approval['department']); ?></p>
                <p><strong>Programme:</strong> <?php echo htmlspecialchars($approval['programme']); ?></p>
                <p><strong>Graduating Level:</strong> <?php echo htmlspecialchars($approval['graduating_level']); ?></p>
                <p><strong>Graduation Session:</strong> <?php echo htmlspecialchars($approval['graduation_session']); ?></p>
                <p><strong>Library Number:</strong> <?php echo !empty($approval['library_no']) ? htmlspecialchars($approval['library_no']) : 'Not provided'; ?></p>
                <p class="mb-0"><strong>Current Unit Status:</strong> <?php echo strtoupper(htmlspecialchars($approval['status'])); ?></p>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm border-0 rounded-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">How this works</h5>
                <p class="text-muted">
                    Tick each requirement only if it has been satisfied. The unit will be approved automatically
                    when all mandatory requirements are satisfied. If required items are not satisfied, the unit
                    remains pending or becomes rejected depending on your remarks and decision.
                </p>
            </div>
        </div>
    </div>
</div>

<form method="POST">
    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Unit Requirements</h5>

            <?php if ($requirements && mysqli_num_rows($requirements) > 0): ?>
                <?php while ($req = mysqli_fetch_assoc($requirements)): ?>
                    <?php
                    $req_id = (int)$req['id'];

                    $submission_result = mysqli_query($conn, "
                        SELECT *
                        FROM student_requirement_submissions
                        WHERE clearance_request_id = '$clearance_request_id' AND requirement_id = '$req_id'
                        ORDER BY submitted_at DESC
                    ");
                    ?>

                    <div class="border rounded-4 p-3 mb-4 bg-light-subtle">
                        <input type="hidden" name="requirement_ids[]" value="<?php echo $req_id; ?>">

                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                            <div>
                                <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($req['requirement_title']); ?></h6>
                                <p class="text-muted mb-2"><?php echo htmlspecialchars($req['description']); ?></p>

                                <div class="small text-muted">
                                    <span class="me-3">
                                        Upload:
                                        <strong><?php echo $req['requires_upload'] ? 'Required' : 'Optional'; ?></strong>
                                    </span>
                                    <span class="me-3">
                                        Ref No:
                                        <strong><?php echo $req['requires_reference_no'] ? 'Required' : 'Optional'; ?></strong>
                                    </span>
                                    <span>
                                        Mandatory:
                                        <strong><?php echo $req['is_mandatory'] ? 'Yes' : 'No'; ?></strong>
                                    </span>
                                </div>
                            </div>

                            <div class="form-check form-switch">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="is_satisfied[<?php echo $req_id; ?>]"
                                    id="satisfied_<?php echo $req_id; ?>"
                                    <?php echo ((int)$req['is_satisfied'] === 1) ? 'checked' : ''; ?>
                                >
                                <label class="form-check-label fw-semibold" for="satisfied_<?php echo $req_id; ?>">
                                    Mark as satisfied
                                </label>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label">Officer Remark for this Requirement</label>
                            <textarea
                                name="remarks[<?php echo $req_id; ?>]"
                                class="form-control"
                                rows="2"
                                placeholder="Add requirement-specific remark"
                            ><?php echo htmlspecialchars($req['verification_remarks'] ?? ''); ?></textarea>
                        </div>

                        <div class="mt-3">
                            <h6 class="fw-bold mb-2">Student Submissions</h6>

                            <?php if ($submission_result && mysqli_num_rows($submission_result) > 0): ?>
                                <?php while ($sub = mysqli_fetch_assoc($submission_result)): ?>
                                    <div class="border rounded-3 p-3 mb-2 bg-white">
                                        <div><strong>Title:</strong> <?php echo htmlspecialchars($sub['document_title']); ?></div>

                                        <?php if (!empty($sub['payment_reference_no'])): ?>
                                            <div><strong>Reference No:</strong> <?php echo htmlspecialchars($sub['payment_reference_no']); ?></div>
                                        <?php endif; ?>

                                        <?php if (!empty($sub['student_note'])): ?>
                                            <div><strong>Student Note:</strong> <?php echo htmlspecialchars($sub['student_note']); ?></div>
                                        <?php endif; ?>

                                        <?php if (!empty($sub['file_path'])): ?>
                                            <div class="mt-2">
                                                <a href="/online_clearance_system/<?php echo htmlspecialchars($sub['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    View Uploaded File
                                                </a>
                                            </div>
                                        <?php endif; ?>

                                        <small class="text-muted d-block mt-2">
                                            Uploaded on <?php echo date('d M Y, h:i A', strtotime($sub['submitted_at'])); ?>
                                        </small>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-muted">No student submission uploaded for this requirement yet.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>

                <div class="border rounded-4 p-3 bg-light">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">General Unit Decision</label>
                            <select name="general_decision" class="form-select">
                                <option value="">Let checklist decide automatically</option>
                                <option value="pending">Keep Pending</option>
                                <option value="rejected">Reject Unit</option>
                            </select>
                            <small class="text-muted">
                                If all mandatory requirements are satisfied, the unit will still auto-approve.
                            </small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">General Unit Remark</label>
                            <textarea name="general_unit_remark" class="form-control" rows="3" placeholder="Overall remark for this unit"><?php echo htmlspecialchars($approval['remarks'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit" name="save_verification" class="btn btn-primary">
                            Save Checklist Verification
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No requirements have been configured for this unit and session yet.</p>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php include '../includes/footer.php'; ?>