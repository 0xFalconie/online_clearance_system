<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function clean_input($data) {
    return htmlspecialchars(trim($data));
}

function redirect($location) {
    header("Location: $location");
    exit();
}

function set_message($type, $message) {
    $_SESSION['message'] = [
        'type' => $type,
        'text' => $message
    ];
}

function display_message() {
    if (isset($_SESSION['message'])) {
        $type = $_SESSION['message']['type'];
        $text = $_SESSION['message']['text'];

        echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$text}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";

        unset($_SESSION['message']);
    }
}

function log_activity($conn, $user_id, $action) {
    $user_id = $user_id ? intval($user_id) : "NULL";
    $action = mysqli_real_escape_string($conn, $action);

    $sql = "INSERT INTO activity_logs (user_id, action) VALUES ($user_id, '$action')";
    mysqli_query($conn, $sql);
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function get_user_role() {
    return $_SESSION['role'] ?? null;
}
?>