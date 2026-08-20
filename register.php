<?php
include 'config/db.php';
include 'includes/functions.php';

$faculties = mysqli_query($conn, "SELECT * FROM faculties ORDER BY faculty_name ASC");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = clean_input($_POST['full_name']);
    $email = clean_input($_POST['email']);
    $matric_no = clean_input($_POST['matric_no']);

    $faculty_id = intval($_POST['faculty_id'] ?? 0);
    $department_id = intval($_POST['department_id'] ?? 0);
    $programme_id = intval($_POST['programme_id'] ?? 0);

    $graduation_session = clean_input($_POST['graduation_session']);
    $password = clean_input($_POST['password']);
    $confirm_password = clean_input($_POST['confirm_password']);

    $errors = [];

    if (
        empty($full_name) || empty($email) || empty($matric_no) ||
        empty($faculty_id) || empty($department_id) || empty($programme_id) ||
        empty($graduation_session) || empty($password) || empty($confirm_password)
    ) {
        $errors[] = "All fields are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    $email_safe = mysqli_real_escape_string($conn, $email);
    $matric_safe = mysqli_real_escape_string($conn, $matric_no);

    $email_check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email_safe'");
    if (mysqli_num_rows($email_check) > 0) {
        $errors[] = "Email already exists.";
    }

    $matric_check = mysqli_query($conn, "SELECT id FROM users WHERE matric_no = '$matric_safe'");
    if (mysqli_num_rows($matric_check) > 0) {
        $errors[] = "Matric number already exists.";
    }

    $faculty_name = '';
    $department_name = '';
    $programme_name = '';
    $graduating_level = '';

    if (empty($errors)) {
        $faculty_result = mysqli_query($conn, "SELECT faculty_name FROM faculties WHERE id = '$faculty_id' LIMIT 1");
        $department_result = mysqli_query($conn, "SELECT department_name, faculty_id FROM departments WHERE id = '$department_id' LIMIT 1");
        $programme_result = mysqli_query($conn, "SELECT programme_name, graduating_level, faculty_id, department_id FROM programmes WHERE id = '$programme_id' LIMIT 1");

        if (
            mysqli_num_rows($faculty_result) === 0 ||
            mysqli_num_rows($department_result) === 0 ||
            mysqli_num_rows($programme_result) === 0
        ) {
            $errors[] = "Invalid academic selection.";
        } else {
            $faculty_row = mysqli_fetch_assoc($faculty_result);
            $department_row = mysqli_fetch_assoc($department_result);
            $programme_row = mysqli_fetch_assoc($programme_result);

            if (
                intval($department_row['faculty_id']) !== $faculty_id ||
                intval($programme_row['faculty_id']) !== $faculty_id ||
                intval($programme_row['department_id']) !== $department_id
            ) {
                $errors[] = "Faculty, department and programme do not match.";
            } else {
                $faculty_name = $faculty_row['faculty_name'];
                $department_name = $department_row['department_name'];
                $programme_name = $programme_row['programme_name'];
                $graduating_level = $programme_row['graduating_level'];
            }
        }
    }

    if (empty($errors)) {
        $full_name_safe = mysqli_real_escape_string($conn, $full_name);
        $faculty_safe = mysqli_real_escape_string($conn, $faculty_name);
        $department_safe = mysqli_real_escape_string($conn, $department_name);
        $programme_safe = mysqli_real_escape_string($conn, $programme_name);
        $graduating_level_safe = mysqli_real_escape_string($conn, $graduating_level);
        $graduation_session_safe = mysqli_real_escape_string($conn, $graduation_session);
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (
                    full_name, email, matric_no, faculty, department, programme,
                    graduating_level, graduation_session, password, role, status
                ) VALUES (
                    '$full_name_safe', '$email_safe', '$matric_safe', '$faculty_safe', '$department_safe', '$programme_safe',
                    '$graduating_level_safe', '$graduation_session_safe', '$hashed_password', 'student', 'active'
                )";

        if (mysqli_query($conn, $sql)) {
            $user_id = mysqli_insert_id($conn);
            log_activity($conn, $user_id, 'Student account registered');
            set_message('success', 'Registration successful. You can now log in.');
            redirect('login.php');
        } else {
            $errors[] = "Something went wrong. Please try again.";
        }
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7">
        <div class="card shadow border-0 rounded-4">
            <div class="card-body p-4">
                <h2 class="fw-bold mb-3 text-center">Graduating Student Registration</h2>
                <p class="text-muted text-center">Create your online clearance account</p>

                <?php
                if (!empty($errors)) {
                    echo "<div class='alert alert-danger'><ul class='mb-0'>";
                    foreach ($errors as $error) {
                        echo "<li>$error</li>";
                    }
                    echo "</ul></div>";
                }
                ?>

                <form method="POST" id="registrationForm">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Matric Number</label>
                        <input type="text" name="matric_no" class="form-control" required value="<?php echo htmlspecialchars($_POST['matric_no'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Faculty</label>
                        <select name="faculty_id" id="faculty_id" class="form-select" required>
                            <option value="">Select Faculty</option>
                            <?php while ($faculty = mysqli_fetch_assoc($faculties)): ?>
                                <option value="<?php echo $faculty['id']; ?>">
                                    <?php echo htmlspecialchars($faculty['faculty_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select name="department_id" id="department_id" class="form-select" required>
                            <option value="">Select Department</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Programme</label>
                        <select name="programme_id" id="programme_id" class="form-select" required>
                            <option value="">Select Programme</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Graduating Level</label>
                        <input type="text" id="graduating_level" class="form-control" readonly placeholder="Auto-filled from programme">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Graduation Session</label>
                        <input type="text" name="graduation_session" class="form-control" placeholder="e.g. 2025/2026" required value="<?php echo htmlspecialchars($_POST['graduation_session'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Register Account</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>