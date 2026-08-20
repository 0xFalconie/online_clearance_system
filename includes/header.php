<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Clearance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/online_clearance_system/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/online_clearance_system/index.php">ClearanceSys</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="/online_clearance_system/index.php">Home</a>
                </li>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] == 'student'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/online_clearance_system/student/dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/online_clearance_system/student/clearance.php">My Clearance</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/online_clearance_system/student/requirements.php">Requirements & Uploads</a>
                        </li>
                                                    <?php elseif ($_SESSION['role'] == 'officer'): ?>
                                <li class="nav-item">
                                    <a class="nav-link" href="/online_clearance_system/officer/dashboard.php">Dashboard</a>
                                </li>
                                
    
                            
                                <li class="nav-item">
                                    <a class="nav-link" href="/online_clearance_system/officer/requests.php">Clearance Requests</a>
                                </li>
                                <?php elseif ($_SESSION['role'] == 'admin'): ?>
                                    <li class="nav-item">
                                        <a class="nav-link" href="/online_clearance_system/admin/dashboard.php">Dashboard</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="/online_clearance_system/admin/announcements.php">Announcements</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="/online_clearance_system/admin/requirements.php">Requirements</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="/online_clearance_system/admin/clearance_requests.php">Clearance Requests</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="/online_clearance_system/admin/faculties.php">Faculties</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="/online_clearance_system/admin/departments.php">Departments</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="/online_clearance_system/admin/programmes.php">Programmes</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" href="/online_clearance_system/admin/activity_logs.php">Activity Logs</a>
                                    </li>
                                <?php endif; ?>

                    <li class="nav-item">
                        <a class="nav-link text-warning" href="/online_clearance_system/logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/online_clearance_system/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/online_clearance_system/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">