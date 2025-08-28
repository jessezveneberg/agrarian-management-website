 
 







<?php
session_start();
include 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $query = "SELECT id, password, role, full_name FROM users WHERE username='$username'";
    $result = mysqli_query($conn, $query);
    if ($row = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_role'] = $row['role'];
            $_SESSION['full_name'] = $row['full_name'];
            log_action($conn, "Вхід користувача: $username");
            header("Location: index.php");
            exit();
        } else {
            $error = "Неправильний пароль!";
        }
    } else {
        $error = "Користувача не знайдено!";
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вхід - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
        <style>
        /* ==========================================================================
   4. Стилі для сторінки входу (login.php)
   ========================================================================== */
.auth {
    max-width: 400px;
    margin: 5rem auto;
    padding: 2.5rem;
    background: #ffffff;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(46, 125, 50, 0.2);
    text-align: center;
    animation: fadeIn 0.6s ease-in-out;
}

.auth h2 {
    color: #2e7d32;
    font-size: 2rem;
    margin-bottom: 1.5rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

form {
    display: flex;
    flex-direction: column;
    gap: 1.2rem;
}

input[type="text"],
input[type="password"] {
    padding: 0.9rem;
    border: 2px solid #e0ece6;
    border-radius: 8px;
    font-size: 1rem;
    color: #333;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}

input[type="text"]:focus,
input[type="password"]:focus {
    border-color: #2e7d32;
    box-shadow: 0 0 5px rgba(46, 125, 50, 0.3);
    outline: none;
}

button[type="submit"] {
    padding: 0.9rem;
    background: linear-gradient(90deg, #2e7d32, #388e3c);
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.4s ease, transform 0.2s ease;
}

button[type="submit"]:hover {
    background: linear-gradient(90deg, #388e3c, #43a047);
    transform: translateY(-2px);
}

.error {
    color: #d32f2f;
    background: #ffebee;
    padding: 0.8rem;
    border-radius: 5px;
    margin-bottom: 1rem;
    font-size: 0.95rem;
    animation: shake 0.5s ease-in-out;
}

.success {
    color: #2e7d32;
    background: #e8f5e9;
    padding: 0.8rem;
    border-radius: 5px;
    margin-bottom: 1rem;
    font-size: 0.95rem;
}

p {
    margin-top: 1rem;
    font-size: 0.9rem;
    color: #666;
}

p a {
    color: #2e7d32;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s ease;
}

p a:hover {
    color: #388e3c;
    text-decoration: underline;
}

/* Анімації */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}

/* Адаптивність для мобільних пристроїв */
@media (max-width: 480px) {
    .auth {
        margin: 2rem auto;
        padding: 1.5rem;
    }

    .auth h2 {
        font-size: 1.5rem;
    }

    input[type="text"],
    input[type="password"] {
        padding: 0.7rem;
        font-size: 0.9rem;
    }

    button[type="submit"] {
        padding: 0.7rem;
        font-size: 1rem;
    }

    .error, .success {
        padding: 0.6rem;
        font-size: 0.85rem;
    }
}
        </style>
</head>
<body>
    <main class="auth">
        <h2>Вхід до системи</h2>
        <?php if ($error) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Логін" required>
            <input type="password" name="password" placeholder="Пароль" required>
            <button type="submit">Увійти</button>
        </form>
        <p>Немає акаунта? <a href="register.php">Зареєструйтеся</a></p>
    </main>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>