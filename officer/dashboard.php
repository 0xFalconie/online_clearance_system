<?php
include '../includes/auth_officer.php';
include '../includes/header.php';
include '../config/db.php';
include '../includes/functions.php';

$unit_name = mysqli_real_escape_string($conn, $_SESSION['department_unit']);

$unit_query = mysqli_query($conn, "SELECT id, unit_name FROM clearance_units WHERE unit_name = '$unit_name' LIMIT 1");
$unit = mysqli_fetch_assoc($unit_query);

$unit_id = $unit['id'] ?? 0;

$total_requests = 0;
$pending_requests = 0;
$approved_requests = 0;
$rejected_requests = 0;

if ($unit_id > 0) {
    $total_requests = mysqli_num_rows(mysqli_query($conn, "
        SELECT id FROM clearance_approvals WHERE unit_id = '$unit_id'
    "));

    $pending_requests = mysqli_num_rows(mysqli_query($conn, "
        SELECT id FROM clearance_approvals WHERE unit_id = '$unit_id' AND status = 'pending'
    "));

    $approved_requests = mysqli_num_rows(mysqli_query($conn, "
        SELECT id FROM clearance_approvals WHERE unit_id = '$unit_id' AND status = 'approved'
    "));

    $rejected_requests = mysqli_num_rows(mysqli_query($conn, "
        SELECT id FROM clearance_approvals WHERE unit_id = '$unit_id' AND status = 'rejected'
    "));
}

$recent_requests = mysqli_query($conn, "
    SELECT ca.id, ca.status, ca.updated_at, u.full_name, u.matric_no, cr.graduation_session
    FROM clearance_approvals ca
    JOIN clearance_requests cr ON ca.clearance_request_id = cr.id
    JOIN users u ON cr.student_id = u.id
    WHERE ca.unit_id = '$unit_id'
    ORDER BY ca.updated_at DESC
    LIMIT 5
");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Department Officer Dashboard</h2>
        <p class="text-muted mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
    </div>
    <a href="requests.php" class="btn btn-primary">View Requests</a>
</div>

<?php display_message(); ?>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Unit</h6>
            <h5 class="fw-bold"><?php echo htmlspecialchars($_SESSION['department_unit']); ?></h5>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Pending</h6>
            <h3><?php echo $pending_requests; ?></h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Approved</h6>
            <h3><?php echo $approved_requests; ?></h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Rejected</h6>
            <h3><?php echo $rejected_requests; ?></h3>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Recent Requests</h5>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Student</th>
                        <th>Matric No</th>
                        <th>Session</th>
                        <th>Status</th>
                        <th>Updated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_requests && mysqli_num_rows($recent_requests) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($recent_requests)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['matric_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['graduation_session']); ?></td>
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
                                <td><?php echo date('d M Y, h:i A', strtotime($row['updated_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No requests found for this unit yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>