<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Отримання загальної кількості продуктів
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
if ($result === false) {
    $total_products = 0;
    error_log("Помилка запиту для total_products: " . mysqli_error($conn));
} else {
    $total_products = mysqli_fetch_assoc($result)['total'] ?? 0;
}

// Отримання загальної кількості замовлень
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders");
if ($result === false) {
    $total_orders = 0;
    error_log("Помилка запиту для total_orders: " . mysqli_error($conn));
} else {
    $total_orders = mysqli_fetch_assoc($result)['total'] ?? 0;
}

// Отримання загального доходу
$result = mysqli_query($conn, "SELECT SUM(amount) as total FROM finances WHERE type='income'");
if ($result === false) {
    $total_income = 0;
    error_log("Помилка запиту для total_income: " . mysqli_error($conn));
} else {
    $total_income = mysqli_fetch_assoc($result)['total'] ?? 0;
}

// Отримання загальних витрат
$result = mysqli_query($conn, "SELECT SUM(amount) as total FROM finances WHERE type='expense'");
if ($result === false) {
    $total_expense = 0;
    error_log("Помилка запиту для total_expense: " . mysqli_error($conn));
} else {
    $total_expense = mysqli_fetch_assoc($result)['total'] ?? 0;
}

// Отримання останніх замовлень
$recent_orders_query = "
    SELECT o.id, o.quantity, o.order_date, c.full_name AS client_name, u.full_name AS user_name
    FROM orders o
    JOIN clients c ON o.client_id = c.id
    JOIN users u ON o.user_id = u.id
    ORDER BY o.order_date DESC LIMIT 5
";
$recent_orders = mysqli_query($conn, $recent_orders_query);
if ($recent_orders === false) {
    error_log("Помилка запиту для recent_orders: " . mysqli_error($conn));
    $recent_orders = [];
}

// Отримання динаміки замовлень (за кількістю)
$order_chart_data_query = "
    SELECT DATE_FORMAT(order_date, '%Y-%m') AS month, SUM(quantity) AS total_quantity
    FROM orders
    GROUP BY month
    ORDER BY month DESC LIMIT 6
";
$order_chart_data = mysqli_query($conn, $order_chart_data_query);
if ($order_chart_data === false) {
    error_log("Помилка запиту для order_chart_data: " . mysqli_error($conn));
    $order_chart_data = [];
}
$chart_labels = [];
$chart_data = [];
while ($row = mysqli_fetch_assoc($order_chart_data)) {
    $chart_labels[] = $row['month'];
    $chart_data[] = $row['total_quantity'] ?: 0;
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель управління - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        #dashboardChart {
            width: 100%;
            height: 400px;
        }
    </style>
</head>
<body>
    <header>
        <h1>Панель управління</h1>
        <nav>
            <a href="dashboard.php">Панель управління</a>
            <?php if (in_array($_SESSION['user_role'], ['admin', 'manager'])) { ?>
                <a href="categories.php">Категорії</a>
                <a href="warehouses.php">Склади</a>
                <a href="suppliers.php">Постачальники</a>
                <a href="products.php">Продукти</a>
                <a href="employees.php">Працівники</a>
                <a href="clients.php">Клієнти</a>
                <a href="orders.php">Замовлення</a>
                <a href="finances.php">Фінанси</a>
            <?php } ?>
            <?php if (in_array($_SESSION['user_role'], ['admin', 'analyst'])) { ?>
                <a href="reports.php">Звіти</a>
            <?php } ?>
            <?php if ($_SESSION['user_role'] == 'admin') { ?>
                <a href="logs.php">Логи</a>
            <?php } ?>
            <a href="logout.php">Вийти</a>
        </nav>
    </header>
    <main>
        <h2>Вітаємо, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
        <div class="dashboard-stats">
            <div class="stat">
                <h3>Продуктів</h3>
                <p><?php echo $total_products; ?></p>
            </div>
            <div class="stat">
                <h3>Замовлень</h3>
                <p><?php echo $total_orders; ?></p>
            </div>
            <div class="stat">
                <h3>Доходи</h3>
                <p><?php echo number_format($total_income, 2); ?> грн</p>
            </div>
            <div class="stat">
                <h3>Витрати</h3>
                <p><?php echo number_format($total_expense, 2); ?> грн</p>
            </div>
        </div>
        <h2>Останні замовлення</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Клієнт</th>
                <th>Користувач</th>
                <th>Кількість</th>
                <th>Дата</th>
            </tr>
            <?php
            if ($recent_orders && mysqli_num_rows($recent_orders) > 0) {
                while ($row = mysqli_fetch_assoc($recent_orders)) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['client_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['user_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['order_date']) . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5'>Немає даних про замовлення.</td></tr>";
            }
            ?>
        </table>
        <h2>Динаміка замовлень</h2>
        <canvas id="dashboardChart"></canvas>
    </main>
    <script>
        const ctx = document.getElementById('dashboardChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Кількість замовлених одиниць',
                    data: <?php echo json_encode($chart_data); ?>,
                    backgroundColor: '#4caf50'
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Кількість'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Місяць'
                        }
                    }
                }
            }
        });
    </script>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>