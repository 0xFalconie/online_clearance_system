<?php
include 'config/db.php';
include 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = clean_input($_POST['email']);
    $password = clean_input($_POST['password']);

    $errors = [];

    if (empty($email) || empty($password)) {
        $errors[] = "Email and password are required.";
    }

    if (empty($errors)) {
        $sql = "SELECT * FROM users WHERE email = '$email' AND status = 'active' LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);

            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['matric_no'] = $user['matric_no'] ?? '';
                $_SESSION['faculty'] = $user['faculty'] ?? '';
                $_SESSION['department'] = $user['department'] ?? '';
                $_SESSION['programme'] = $user['programme'] ?? '';
                $_SESSION['graduating_level'] = $user['graduating_level'] ?? '';
                $_SESSION['graduation_session'] = $user['graduation_session'] ?? '';
                $_SESSION['department_unit'] = $user['department_unit'] ?? '';

                log_activity($conn, $user['id'], "Logged into the system");

                if ($user['role'] == 'student') {
                    redirect('student/dashboard.php');
                } elseif ($user['role'] == 'officer') {
                    redirect('officer/dashboard.php');
                } elseif ($user['role'] == 'admin') {
                    redirect('admin/dashboard.php');
                } else {
                    $errors[] = "Unknown role detected.";
                }
            } else {
                $errors[] = "Invalid email or password.";
            }
        } else {
            $errors[] = "Invalid email or password.";
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow border-0 rounded-4">
            <div class="card-body p-4">
                <h2 class="fw-bold mb-3 text-center">Login</h2>
                <p class="text-muted text-center">Access your clearance dashboard</p>

                <?php display_message(); ?>

                <?php
                if (!empty($errors)) {
                    echo "<div class='alert alert-danger'><ul class='mb-0'>";
                    foreach ($errors as $error) {
                        echo "<li>$error</li>";
                    }
                    echo "</ul></div>";
                }
                ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required value="<?php echo $_POST['email'] ?? ''; ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-dark w-100">Login</button>
                </form>

              <!--  <div class="mt-4">
                    <h6 class="fw-bold">Test Accounts</h6>
                    <small class="d-block text-muted">Admin: admin@clearance.com / admin123</small>
                    <small class="d-block text-muted">Library: library@clearance.com / admin123</small>
                    <small class="d-block text-muted">Bursary: bursary@clearance.com / admin123</small>
                </div> -->

                <p class="text-center mt-3 mb-0">
                    No account yet? <a href="register.php">Register here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>