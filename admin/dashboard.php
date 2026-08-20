<?php
include '../includes/auth_admin.php';
include '../includes/header.php';
include '../config/db.php';
include '../includes/functions.php';

$total_students = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users WHERE role='student'"));
$total_officers = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users WHERE role='officer'"));
$total_requests = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM clearance_requests"));
$total_faculties = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM faculties"));
$total_departments = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM departments"));
$total_programmes = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM programmes"));

$pending_requests = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM clearance_requests WHERE overall_status='pending'"));
$in_progress_requests = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM clearance_requests WHERE overall_status='in_progress'"));
$cleared_requests = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM clearance_requests WHERE overall_status='cleared'"));
$rejected_requests = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM clearance_requests WHERE overall_status='rejected'"));

$recent_requests = mysqli_query($conn, "
    SELECT cr.*, u.full_name, u.matric_no, u.department, u.programme
    FROM clearance_requests cr
    JOIN users u ON cr.student_id = u.id
    ORDER BY cr.initiated_at DESC
    LIMIT 6
");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Admin Dashboard</h2>
        <p class="text-muted mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
    </div>
</div>

<?php display_message(); ?>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Total Students</h6>
            <h3><?php echo $total_students; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Officers</h6>
            <h3><?php echo $total_officers; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Clearance Requests</h6>
            <h3><?php echo $total_requests; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Cleared Students</h6>
            <h3><?php echo $cleared_requests; ?></h3>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Pending</h6>
            <h3><?php echo $pending_requests; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">In Progress</h6>
            <h3><?php echo $in_progress_requests; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Rejected</h6>
            <h3><?php echo $rejected_requests; ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Faculties</h6>
            <h3><?php echo $total_faculties; ?></h3>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <a href="clearance_requests.php" class="btn btn-outline-primary w-100">Track Requests</a>
    </div>
    <div class="col-md-3">
        <a href="faculties.php" class="btn btn-outline-primary w-100">Manage Faculties</a>
    </div>
    <div class="col-md-3">
        <a href="programmes.php" class="btn btn-outline-primary w-100">Manage Programmes</a>
    </div>
    <div class="col-md-3">
        <a href="activity_logs.php" class="btn btn-outline-dark w-100">Activity Logs</a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Recent Clearance Activity</h5>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Student</th>
                        <th>Matric No</th>
                        <th>Department</th>
                        <th>Programme</th>
                        <th>Session</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_requests && mysqli_num_rows($recent_requests) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($recent_requests)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['matric_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['department']); ?></td>
                                <td><?php echo htmlspecialchars($row['programme']); ?></td>
                                <td><?php echo htmlspecialchars($row['graduation_session']); ?></td>
                                <td class="text-capitalize"><?php echo str_replace('_', ' ', htmlspecialchars($row['overall_status'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No clearance activity yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>