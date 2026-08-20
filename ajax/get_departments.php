<?php
include '../config/db.php';

if (isset($_POST['faculty_id'])) {
    $faculty_id = intval($_POST['faculty_id']);

    $query = mysqli_query($conn, "SELECT id, department_name FROM departments WHERE faculty_id = '$faculty_id' ORDER BY department_name ASC");

    echo '<option value="">Select Department</option>';

    while ($row = mysqli_fetch_assoc($query)) {
        echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['department_name']) . '</option>';
    }
}
?>