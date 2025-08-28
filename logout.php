<?php
include 'config.php';
if (isset($_SESSION['user_id'])) {
    log_action($conn, "Вихід користувача: {$_SESSION['full_name']}");
    session_destroy();
}
header("Location: login.php");
exit();
?>