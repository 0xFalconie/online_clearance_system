<?php
include '../includes/auth_student.php';
include '../includes/header.php';
include '../config/db.php';
include '../includes/functions.php';

$student_id = $_SESSION['user_id'];
$graduation_session = $_SESSION['graduation_session'];

$request_sql = "SELECT * FROM clearance_requests 
                WHERE student_id = '$student_id' 
                AND graduation_session = '$graduation_session' 
                LIMIT 1";
$request_result = mysqli_query($conn, $request_sql);
$request = mysqli_fetch_assoc($request_result);

$overall_status = $request['overall_status'] ?? 'not_started';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Student Dashboard</h2>
        <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
    </div>
    <a href="clearance.php" class="btn btn-primary">My Clearance</a>
</div>

<?php display_message(); ?>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Student Name</h6>
            <h5 class="fw-bold"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h5>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Matric Number</h6>
            <h5 class="fw-bold"><?php echo htmlspecialchars($_SESSION['matric_no']); ?></h5>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card dashboard-card p-3">
            <h6 class="text-muted">Clearance Status</h6>
            <h5 class="fw-bold text-capitalize"><?php echo str_replace('_', ' ', htmlspecialchars($overall_status)); ?></h5>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card dashboard-card p-3 h-100">
            <h5 class="fw-bold mb-3">Academic Information</h5>
            <p class="mb-2"><strong>Faculty:</strong> <?php echo htmlspecialchars($_SESSION['faculty']); ?></p>
            <p class="mb-2"><strong>Department:</strong> <?php echo htmlspecialchars($_SESSION['department']); ?></p>
            <p class="mb-2"><strong>Programme:</strong> <?php echo htmlspecialchars($_SESSION['programme']); ?></p>
            <p class="mb-2"><strong>Graduating Level:</strong> <?php echo htmlspecialchars($_SESSION['graduating_level']); ?></p>
            <p class="mb-0"><strong>Graduation Session:</strong> <?php echo htmlspecialchars($_SESSION['graduation_session']); ?></p>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card dashboard-card p-3 h-100">
            <h5 class="fw-bold mb-3">Clearance Action</h5>

            <?php if ($overall_status === 'not_started'): ?>
                <p class="text-muted">You have not started your final clearance yet.</p>
                <a href="clearance.php" class="btn btn-outline-primary">Start Clearance</a>
            <?php elseif ($overall_status === 'cleared'): ?>
                <p class="text-success">Your clearance has been completed successfully.</p>
                <a href="clearance.php" class="btn btn-success">View and Print Slip</a>
            <?php elseif ($overall_status === 'rejected'): ?>
                <p class="text-danger">One or more units rejected your clearance. Review remarks on your clearance page.</p>
                <a href="clearance.php" class="btn btn-danger">View Clearance Remarks</a>
            <?php else: ?>
                <p class="text-primary">Your clearance is currently in progress.</p>
                <a href="clearance.php" class="btn btn-outline-primary">Track Progress</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>