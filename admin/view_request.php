<?php
include '../includes/auth_admin.php';
include '../config/db.php';
include '../includes/functions.php';

$request_id = intval($_GET['id'] ?? 0);

if ($request_id <= 0) {
    set_message('danger', 'Invalid request.');
    redirect('clearance_requests.php');
}

$request_query = mysqli_query($conn, "
    SELECT
        cr.*,
        u.full_name,
        u.email,
        u.matric_no,
        u.faculty,
        u.department,
        u.programme,
        u.graduating_level
    FROM clearance_requests cr
    JOIN users u ON cr.student_id = u.id
    WHERE cr.id = '$request_id'
    LIMIT 1
");

if (!$request_query || mysqli_num_rows($request_query) === 0) {
    set_message('danger', 'Clearance request not found.');
    redirect('clearance_requests.php');
}

$request = mysqli_fetch_assoc($request_query);

$approvals = mysqli_query($conn, "
    SELECT
        ca.*,
        cu.unit_name,
        officer.full_name AS officer_name
    FROM clearance_approvals ca
    JOIN clearance_units cu ON ca.unit_id = cu.id
    LEFT JOIN users officer ON ca.officer_id = officer.id
    WHERE ca.clearance_request_id = '$request_id'
    ORDER BY cu.unit_name ASC
");

$total_units = 0;
$approved_units = 0;
$pending_units = 0;
$rejected_units = 0;

$approval_rows = [];

while ($row = mysqli_fetch_assoc($approvals)) {
    $approval_rows[] = $row;
    $total_units++;

    if ($row['status'] === 'approved') {
        $approved_units++;
    } elseif ($row['status'] === 'rejected') {
        $rejected_units++;
    } else {
        $pending_units++;
    }
}

$progress = $total_units > 0 ? round(($approved_units / $total_units) * 100) : 0;

include '../includes/header.php';
?>

<div class="mb-4 d-flex flex-wrap gap-2">
    <a href="print_request.php?id=<?php echo $request['id']; ?>" target="_blank" class="btn btn-dark">
        Print Clearance Report
    </a>
</div>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Clearance Request Details</h2>
        <p class="text-muted mb-0">Full monitoring view for this student</p>
    </div>
    <a href="clearance_requests.php" class="btn btn-outline-dark">Back</a>
</div>

<?php display_message(); ?>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Overall Status</h6>
            <h5 class="fw-bold text-capitalize"><?php echo str_replace('_', ' ', htmlspecialchars($request['overall_status'])); ?></h5>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Approved Units</h6>
            <h5 class="fw-bold"><?php echo $approved_units; ?></h5>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Pending Units</h6>
            <h5 class="fw-bold"><?php echo $pending_units; ?></h5>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Rejected Units</h6>
            <h5 class="fw-bold"><?php echo $rejected_units; ?></h5>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 mb-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Student Information</h5>

        <div class="row g-3">
            <div class="col-md-6"><strong>Full Name:</strong> <?php echo htmlspecialchars($request['full_name']); ?></div>
            <div class="col-md-6"><strong>Email:</strong> <?php echo htmlspecialchars($request['email']); ?></div>
            <div class="col-md-6"><strong>Matric Number:</strong> <?php echo htmlspecialchars($request['matric_no']); ?></div>
            <div class="col-md-6"><strong>Faculty:</strong> <?php echo htmlspecialchars($request['faculty']); ?></div>
            <div class="col-md-6"><strong>Department:</strong> <?php echo htmlspecialchars($request['department']); ?></div>
            <div class="col-md-6"><strong>Programme:</strong> <?php echo htmlspecialchars($request['programme']); ?></div>
            <div class="col-md-6"><strong>Graduating Level:</strong> <?php echo htmlspecialchars($request['graduating_level']); ?></div>
            <div class="col-md-6"><strong>Graduation Session:</strong> <?php echo htmlspecialchars($request['graduation_session']); ?></div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="fw-bold mb-0">Clearance Progress</h5>
            <span class="fw-bold"><?php echo $progress; ?>%</span>
        </div>

        <div class="progress" style="height: 18px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated"
                 role="progressbar"
                 style="width: <?php echo $progress; ?>%;">
                <?php echo $progress; ?>%
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Unit-by-Unit Clearance Breakdown</h5>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>S/N</th>
                        <th>Unit</th>
                        <th>Status</th>
                        <th>Officer</th>
                        <th>Remarks</th>
                        <th>Updated At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($approval_rows)): ?>
                        <?php $sn = 1; ?>
                        <?php foreach ($approval_rows as $row): ?>
                            <tr>
                                <td><?php echo $sn++; ?></td>
                                <td><?php echo htmlspecialchars($row['unit_name']); ?></td>
                                <td>
                                    <?php
                                    $badge = 'secondary';
                                    if ($row['status'] == 'approved') $badge = 'success';
                                    elseif ($row['status'] == 'rejected') $badge = 'danger';
                                    elseif ($row['status'] == 'pending') $badge = 'warning';
                                    ?>
                                    <span class="badge bg-<?php echo $badge; ?>">
                                        <?php echo strtoupper($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo !empty($row['officer_name']) ? htmlspecialchars($row['officer_name']) : '<span class="text-muted">Not yet assigned</span>'; ?>
                                </td>
                                <td>
                                    <?php echo !empty($row['remarks']) ? htmlspecialchars($row['remarks']) : '<span class="text-muted">No remarks</span>'; ?>
                                </td>
                                <td><?php echo date('d M Y, h:i A', strtotime($row['updated_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No unit approvals found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>