 

<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$role = $_SESSION['user_role'];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>АгроСистема</title>
           <style>
        /* ==========================================================================
   3. Стилі для головної сторінки (index.php)
   ========================================================================== */
header {
    background: linear-gradient(90deg, #2e7d32, #43a047);
    color: #fff;
    padding: 2rem 1.5rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 3px solid #388e3c;
}

header h1 {
    font-size: 2.2rem;
    font-weight: 700;
    text-align: center;
    text-transform: uppercase;
    letter-spacing: 2px;
    animation: fadeInDown 0.7s ease-in-out;
}

nav {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 1rem;
    margin-top: 1.5rem;
    background: rgba(255, 255, 255, 0.1);
    padding: 1rem;
    border-radius: 10px;
}

nav a {
    color: #fff;
    text-decoration: none;
    padding: 0.8rem 1.5rem;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    transition: background 0.3s ease, transform 0.2s ease, color 0.3s ease;
    background: rgba(255, 255, 255, 0.2);
}

nav a:hover {
    background: #fff;
    color: #2e7d32;
    transform: translateY(-2px);
}

main {
    max-width: 1200px;
    margin: 3rem auto;
    padding: 0 1.5rem;
    text-align: center;
    background: #fff;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
    animation: fadeIn 0.8s ease-in-out;
}

main h2 {
    color: #2e7d32;
    font-size: 1.8rem;
    margin-bottom: 1.5rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

main p {
    font-size: 1.1rem;
    color: #555;
    line-height: 1.8;
    margin-bottom: 2rem;
}

/* Анімації */
@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* Адаптивність для мобільних пристроїв */
@media (max-width: 768px) {
    header h1 {
        font-size: 1.7rem;
    }

    nav {
        flex-direction: column;
        align-items: center;
    }

    nav a {
        width: 100%;
        text-align: center;
        margin: 0.5rem 0;
    }

    main {
        margin: 1.5rem auto;
        padding: 1.5rem;
    }

    main h2 {
        font-size: 1.5rem;
    }

    main p {
        font-size: 1rem;
    }
}
        </style>
</head>
<body>
    <header>
        <h1>Інформаційна система для сільськогосподарського підприємства</h1>
        <nav>
            <a href="dashboard.php">Панель управління</a>
            <?php
            $role = $_SESSION['user_role'];
            if (in_array($role, ['admin', 'manager'])) {
                echo '<a href="categories.php">Категорії</a>';
                echo '<a href="warehouses.php">Склади</a>';
                echo '<a href="suppliers.php">Постачальники</a>';
                echo '<a href="products.php">Продукти</a>';
                echo '<a href="employees.php">Працівники</a>';
                echo '<a href="clients.php">Клієнти</a>';
                echo '<a href="orders.php">Замовлення</a>';
                echo '<a href="finances.php">Фінанси</a>';
            }
            if (in_array($role, ['admin', 'analyst'])) {
                echo '<a href="reports.php">Звіти</a>';
            }
            if ($role == 'admin') {
                echo '<a href="logs.php">Логи</a>';
            }
            ?>
            <a href="logout.php">Вийти</a>
        </nav>
    </header>
    <main>
        <h2>Ласкаво просимо, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
        <p>Ваша роль: <?php echo ucfirst(str_replace(['admin', 'manager', 'analyst', 'worker'], ['Адмін', 'Менеджер', 'Аналітик', 'Працівник'], $role)); ?></p>
        <p>Оберіть розділ у меню для управління даними або аналітики.</p>
    </main>
    <script src="script.js"></script>
</body>
</html>