<?php
include '../includes/auth_student.php';
include '../config/db.php';
include '../includes/functions.php';

$student_id = $_SESSION['user_id'];
$graduation_session = $_SESSION['graduation_session'];

// Handle clearance initiation
if (isset($_POST['start_clearance'])) {
    $library_no = clean_input($_POST['library_no']);

    if (empty($library_no)) {
        set_message('danger', 'Library Number is required before initiating clearance.');
        redirect('clearance.php');
    }

    $library_no_safe = mysqli_real_escape_string($conn, $library_no);

    $check_sql = "SELECT * FROM clearance_requests 
                  WHERE student_id = '$student_id' 
                  AND graduation_session = '$graduation_session' 
                  LIMIT 1";
    $check_result = mysqli_query($conn, $check_sql);

    if (mysqli_num_rows($check_result) > 0) {
        set_message('warning', 'You have already initiated clearance for this graduation session.');
        redirect('clearance.php');
    } else {
        $insert_request = "INSERT INTO clearance_requests (
                                student_id, clearance_title, graduation_session, library_no, overall_status
                           ) VALUES (
                                '$student_id', 'Final Year Clearance', '$graduation_session', '$library_no_safe', 'pending'
                           )";
        
        if (mysqli_query($conn, $insert_request)) {
            $clearance_request_id = mysqli_insert_id($conn);

            $units_query = mysqli_query($conn, "SELECT * FROM clearance_units ORDER BY unit_name ASC");
            while ($unit = mysqli_fetch_assoc($units_query)) {
                $unit_id = $unit['id'];
                mysqli_query($conn, "INSERT INTO clearance_approvals (clearance_request_id, unit_id, status)
                                     VALUES ('$clearance_request_id', '$unit_id', 'pending')");
            }

            log_activity($conn, $student_id, "Initiated final clearance for session {$graduation_session}");
            set_message('success', 'Clearance initiated successfully.');
            redirect('clearance.php');
        } else {
            set_message('danger', 'Unable to initiate clearance. Please try again.');
            redirect('clearance.php');
        }
    }
}

// Fetch student clearance request
$request_sql = "SELECT * FROM clearance_requests 
                WHERE student_id = '$student_id' 
                AND graduation_session = '$graduation_session'
                LIMIT 1";
$request_result = mysqli_query($conn, $request_sql);
$request = mysqli_fetch_assoc($request_result);

// Progress setup
$total_units = 0;
$approved_units = 0;
$rejected_units = 0;
$pending_units = 0;
$progress_percent = 0;

$approval_rows = [];

if ($request) {
    $request_id = $request['id'];

    $approval_sql = "SELECT ca.*, cu.unit_name
                     FROM clearance_approvals ca
                     JOIN clearance_units cu ON ca.unit_id = cu.id
                     WHERE ca.clearance_request_id = '$request_id'
                     ORDER BY cu.unit_name ASC";
    $approval_result = mysqli_query($conn, $approval_sql);

    while ($row = mysqli_fetch_assoc($approval_result)) {
        $approval_rows[] = $row;
        $total_units++;

        if ($row['status'] == 'approved') {
            $approved_units++;
        } elseif ($row['status'] == 'rejected') {
            $rejected_units++;
        } else {
            $pending_units++;
        }
    }

    if ($total_units > 0) {
        $progress_percent = round(($approved_units / $total_units) * 100);
    }

    $new_status = 'pending';

    if ($rejected_units > 0) {
        $new_status = 'rejected';
    } elseif ($approved_units == $total_units && $total_units > 0) {
        $new_status = 'cleared';
    } elseif ($approved_units > 0 || $pending_units > 0) {
        $new_status = 'in_progress';
    }

    if ($request['overall_status'] !== $new_status) {
        mysqli_query($conn, "UPDATE clearance_requests 
                             SET overall_status = '$new_status' 
                             WHERE id = '$request_id'");
        $request['overall_status'] = $new_status;
    }
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">My Clearance</h2>
        <p class="text-muted mb-0">Monitor your final clearance progress</p>
    </div>
</div>

<?php display_message(); ?>

<?php if (!$request): ?>
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">Final Year Clearance</h4>
            <p class="text-muted">
                You have not started your clearance for the <strong><?php echo $_SESSION['graduation_session']; ?></strong> graduation session.
            </p>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="border rounded-3 p-3 bg-light">
                        <strong>Student:</strong><br>
                        <?php echo $_SESSION['full_name']; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded-3 p-3 bg-light">
                        <strong>Matric Number:</strong><br>
                        <?php echo $_SESSION['matric_no']; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded-3 p-3 bg-light">
                        <strong>Programme:</strong><br>
                        <?php echo $_SESSION['programme']; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded-3 p-3 bg-light">
                        <strong>Graduation Session:</strong><br>
                        <?php echo $_SESSION['graduation_session']; ?>
                    </div>
                </div>
            </div>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Library Number</label>
                    <input type="text" name="library_no" class="form-control" placeholder="Enter your library number" required>
                </div>

                <button type="submit" name="start_clearance" class="btn btn-primary">
                    Initiate Clearance
                </button>
            </form>
        </div>
    </div>
<?php else: ?>

    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card dashboard-card p-3">
                <h6 class="text-muted">Overall Status</h6>
                <h4 class="fw-bold text-capitalize"><?php echo str_replace('_', ' ', $request['overall_status']); ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card p-3">
                <h6 class="text-muted">Library Number</h6>
                <h4 class="fw-bold"><?php echo htmlspecialchars($request['library_no']); ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card p-3">
                <h6 class="text-muted">Approved Units</h6>
                <h4 class="fw-bold"><?php echo $approved_units; ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card p-3">
                <h6 class="text-muted">Pending Units</h6>
                <h4 class="fw-bold"><?php echo $pending_units; ?></h4>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold mb-0">Clearance Progress</h5>
                <span class="fw-bold"><?php echo $progress_percent; ?>%</span>
            </div>

            <div class="progress" style="height: 18px;">
                <div class="progress-bar progress-bar-striped progress-bar-animated"
                     role="progressbar"
                     style="width: <?php echo $progress_percent; ?>%;">
                    <?php echo $progress_percent; ?>%
                </div>
            </div>
        </div>
    </div>
    <div class="card shadow-sm border-0 rounded-4 mb-4">
    <div class="card-body p-4 d-flex flex-wrap gap-2">
        <a href="requirements.php" class="btn btn-primary">
            Open Requirements & Uploads
        </a>

        <?php if ($request['overall_status'] === 'cleared'): ?>
            <a href="print_slip.php?id=<?php echo $request['id']; ?>" target="_blank" class="btn btn-success">
                Print Final Clearance Slip
            </a>
        <?php else: ?>
            <button class="btn btn-secondary" disabled>
                Clearance Slip Not Yet Available
            </button>
        <?php endif; ?>
    </div>
</div>

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">Department Clearance Status</h4>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>S/N</th>
                            <th>Unit</th>
                            <th>Status</th>
                            <th>Remarks</th>
                            <th>Last Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($approval_rows)): ?>
                            <?php $sn = 1; ?>
                            <?php foreach ($approval_rows as $row): ?>
                                <tr>
                                    <td><?php echo $sn++; ?></td>
                                    <td><?php echo $row['unit_name']; ?></td>
                                    <td>
                                        <?php
                                        $badge = 'secondary';
                                        if ($row['status'] == 'approved') $badge = 'success';
                                        elseif ($row['status'] == 'rejected') $badge = 'danger';
                                        elseif ($row['status'] == 'pending') $badge = 'warning';
                                        ?>
                                        <span class="badge bg-<?php echo $badge; ?> text-uppercase">
                                            <?php echo $row['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo !empty($row['remarks']) ? $row['remarks'] : '<span class="text-muted">No remarks</span>'; ?></td>
                                    <td><?php echo date('d M Y, h:i A', strtotime($row['updated_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No approval records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>