<?php
include '../includes/auth_officer.php';
include '../config/db.php';
include '../includes/functions.php';

$approval_id = intval($_GET['id'] ?? 0);
$officer_id = $_SESSION['user_id'];
$unit_name = mysqli_real_escape_string($conn, $_SESSION['department_unit']);

$unit_query = mysqli_query($conn, "SELECT id FROM clearance_units WHERE unit_name = '$unit_name' LIMIT 1");
$unit = mysqli_fetch_assoc($unit_query);
$unit_id = $unit['id'] ?? 0;

if ($approval_id <= 0 || $unit_id <= 0) {
    set_message('danger', 'Invalid request.');
    redirect('requests.php');
}

$review_query = mysqli_query($conn, "
    SELECT
        ca.*,
        cr.id AS request_id,
        cr.graduation_session,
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

if (!$review_query || mysqli_num_rows($review_query) === 0) {
    set_message('danger', 'Request not found or access denied.');
    redirect('requests.php');
}

$request = mysqli_fetch_assoc($review_query);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $decision = clean_input($_POST['decision']);
    $remarks = clean_input($_POST['remarks']);

    if (!in_array($decision, ['approved', 'rejected'])) {
        set_message('danger', 'Invalid decision selected.');
        redirect("review_request.php?id=$approval_id");
    }

    $decision_safe = mysqli_real_escape_string($conn, $decision);
    $remarks_safe = mysqli_real_escape_string($conn, $remarks);

    $update = mysqli_query($conn, "
        UPDATE clearance_approvals
        SET
            status = '$decision_safe',
            remarks = '$remarks_safe',
            officer_id = '$officer_id',
            updated_at = CURRENT_TIMESTAMP
        WHERE id = '$approval_id' AND unit_id = '$unit_id'
    ");

    if ($update) {
        log_activity($conn, $officer_id, ucfirst($decision) . " clearance for student {$request['matric_no']} in {$unit_name}");
        set_message('success', 'Clearance decision submitted successfully.');
        redirect('requests.php');
    } else {
        set_message('danger', 'Unable to submit decision.');
        redirect("review_request.php?id=$approval_id");
    }
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Review Clearance Request</h2>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($_SESSION['department_unit']); ?> Unit Review</p>
    </div>
    <a href="requests.php" class="btn btn-outline-dark">Back</a>
</div>

<?php display_message(); ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 rounded-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Student Information</h5>

                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($request['full_name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($request['email']); ?></p>
                <p><strong>Matric Number:</strong> <?php echo htmlspecialchars($request['matric_no']); ?></p>
                <p><strong>Faculty:</strong> <?php echo htmlspecialchars($request['faculty']); ?></p>
                <p><strong>Department:</strong> <?php echo htmlspecialchars($request['department']); ?></p>
                <p><strong>Programme:</strong> <?php echo htmlspecialchars($request['programme']); ?></p>
                <p><strong>Graduating Level:</strong> <?php echo htmlspecialchars($request['graduating_level']); ?></p>
                <p><strong>Graduation Session:</strong> <?php echo htmlspecialchars($request['graduation_session']); ?></p>
                <p class="mb-0"><strong>Overall Clearance Status:</strong> <?php echo str_replace('_', ' ', htmlspecialchars($request['overall_status'])); ?></p>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm border-0 rounded-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Decision Form</h5>

                <div class="mb-3">
                    <strong>Current Unit Status:</strong>
                    <span class="badge bg-<?php echo $request['status'] === 'approved' ? 'success' : ($request['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                        <?php echo strtoupper(htmlspecialchars($request['status'])); ?>
                    </span>
                </div>

                <div class="mb-3">
                    <strong>Current Remarks:</strong><br>
                    <span class="text-muted">
                        <?php echo !empty($request['remarks']) ? htmlspecialchars($request['remarks']) : 'No remarks yet.'; ?>
                    </span>
                </div>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Decision</label>
                        <select name="decision" class="form-select" required>
                            <option value="">Select Decision</option>
                            <option value="approved">Approve</option>
                            <option value="rejected">Reject</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="4" placeholder="Enter reason, note, or approval remark"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Submit Decision</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>