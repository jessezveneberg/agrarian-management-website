<?php
ob_start();
session_start();
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'agriculture_db';

$conn = mysqli_connect($host, $user, $password, $dbname);

if (!$conn) {
    die("Помилка підключення: " . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8');

function log_action($conn, $action) {
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : NULL;
    $action = mysqli_real_escape_string($conn, $action);
    $query = "INSERT INTO logs (user_id, action) VALUES ($user_id, '$action')";
    mysqli_query($conn, $query);
}

function check_role($roles) {
    if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], $roles)) {
        header("Location: index.php");
        exit();
    }
}

function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function check_session($conn) {
    // Проверяем, инициализирована ли сессия
    if (session_status() === PHP_SESSION_ACTIVE) {
        // Проверяем наличие обязательных данных сессии (например, user_id)
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            // Если сессия недействительна, перенаправляем на логин
            header("Location: login.php");
            exit();
        }
    } else {
        // Если сессия не активна, запускаем её и перенаправляем на логин
        session_start();
        header("Location: login.php");
        exit();
    }

    // Дополнительная проверка: можно добавить валидацию роли или других данных
    if (!isset($_SESSION['user_role'])) {
        $_SESSION['user_role'] = 'guest'; // Значение по умолчанию, если роли нет
    }

    // Логируем успешную проверку (опционально)
    log_action($conn, "Session checked for user_id: " . $_SESSION['user_id']);
}
?>