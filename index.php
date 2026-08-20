<?php
include 'config/db.php';
include 'includes/header.php';

$active_announcements = mysqli_query($conn, "
    SELECT * FROM announcements
    WHERE is_active = 1
    ORDER BY created_at DESC
    LIMIT 3
");
?>

<div class="row align-items-center py-5">
    <div class="col-lg-6">
        <span class="badge bg-primary-subtle text-primary mb-3 px-3 py-2">Final Year Project System</span>
        <h1 class="display-5 fw-bold mb-3">Online Clearance System for Graduating Students</h1>
        <p class="lead text-muted">
            A secure and professional platform that digitizes the student clearance process,
            improves efficiency, promotes transparency, and enables real-time monitoring.
        </p>

        <div class="mt-4">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['role'] === 'student'): ?>
                    <a href="student/dashboard.php" class="btn btn-primary btn-lg me-2">Go to Dashboard</a>
                    <a href="student/clearance.php" class="btn btn-outline-dark btn-lg">My Clearance</a>
                <?php elseif ($_SESSION['role'] === 'officer'): ?>
                    <a href="officer/dashboard.php" class="btn btn-primary btn-lg me-2">Go to Dashboard</a>
                    <a href="officer/requests.php" class="btn btn-outline-dark btn-lg">View Requests</a>
                <?php elseif ($_SESSION['role'] === 'admin'): ?>
                    <a href="admin/dashboard.php" class="btn btn-primary btn-lg me-2">Go to Dashboard</a>
                    <a href="admin/clearance_requests.php" class="btn btn-outline-dark btn-lg">Track Requests</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary btn-lg me-2">Student Register</a>
                <a href="login.php" class="btn btn-outline-dark btn-lg">Login</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6 mt-4 mt-lg-0">
        <div class="hero-box shadow">
            <h3 class="fw-bold mb-3">
                <?php if (isset($_SESSION['user_id'])): ?>
                    Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                <?php else: ?>
                    Why this system matters
                <?php endif; ?>
            </h3>

            <?php if (isset($_SESSION['user_id'])): ?>
                <p class="mb-0">
                    You are currently logged in as
                    <strong><?php echo ucfirst(htmlspecialchars($_SESSION['role'])); ?></strong>.
                    Use the buttons on the left to continue to your workspace and manage your activities in the system.
                </p>
            <?php else: ?>
                <p>
                    The traditional manual clearance method is often slow, stressful, error-prone and lacks transparency.
                    This system provides a centralized online process where students, departments and administrators
                    can complete and monitor clearance efficiently.
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($active_announcements && mysqli_num_rows($active_announcements) > 0): ?>
    <div class="row mt-3">
        <div class="col-12">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <h4 class="fw-bold mb-3">Latest Clearance Announcements</h4>

                    <?php while ($announcement = mysqli_fetch_assoc($active_announcements)): ?>
                        <div class="border rounded-4 p-3 mb-3">
                            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($announcement['title']); ?></h5>
                            <small class="text-muted d-block mb-2">
                                Session: <?php echo htmlspecialchars($announcement['graduation_session']); ?> |
                                Posted on <?php echo date('d M Y, h:i A', strtotime($announcement['created_at'])); ?>
                            </small>
                            <div class="announcement-content">
                                <?php echo $announcement['content']; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4 mt-3">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h5 class="fw-bold">Student Access</h5>
                <p class="text-muted mb-0">Register, login, upload required evidence, initiate clearance, and monitor your progress online.</p>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h5 class="fw-bold">Checklist Verification</h5>
                <p class="text-muted mb-0">Relevant units verify students using defined clearance requirements and supporting documents.</p>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h5 class="fw-bold">Admin Monitoring</h5>
                <p class="text-muted mb-0">Track student clearance records, announcements, requirements and progress in real time.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>