<?php
include '../config/db.php';

if (!isset($_POST['department_id'])) {
    echo '<option value="">No department received</option>';
    exit;
}

$department_id = intval($_POST['department_id']);

if ($department_id <= 0) {
    echo '<option value="">Invalid department</option>';
    exit;
}

$sql = "SELECT id, programme_name, graduating_level 
        FROM programmes 
        WHERE department_id = '$department_id'
        ORDER BY programme_name ASC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo '<option value="">SQL Error: ' . htmlspecialchars(mysqli_error($conn)) . '</option>';
    exit;
}

echo '<option value="">Select Programme</option>';

if (mysqli_num_rows($result) === 0) {
    echo '<option value="">No programmes found</option>';
    exit;
}

while ($row = mysqli_fetch_assoc($result)) {
    echo '<option value="' . $row['id'] . '" data-level="' . htmlspecialchars($row['graduating_level']) . '">'
        . htmlspecialchars($row['programme_name']) .
        '</option>';
}
?>