<?php
include 'config.php';
check_role(['admin', 'analyst']);

$date_from = isset($_GET['date_from']) ? mysqli_real_escape_string($conn, $_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? mysqli_real_escape_string($conn, $_GET['date_to']) : '';

$where = [];
if ($date_from) $where[] = "o.order_date >= '$date_from'";
if ($date_to) $where[] = "o.order_date <= '$date_to'";
$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Звіт по продуктах за категоріями
$product_report_query = "
    SELECT c.name AS category_name, COUNT(p.id) AS product_count, SUM(p.quantity) AS total_quantity
    FROM products p
    JOIN product_categories pc ON p.id = pc.product_id
    JOIN categories c ON pc.category_id = c.id
    GROUP BY c.id
";
$product_report = mysqli_query($conn, $product_report_query);
if ($product_report === false) {
    error_log("Помилка запиту для product_report: " . mysqli_error($conn));
    $product_report = [];
}

// Звіт по складах
$warehouse_report_query = "
    SELECT w.name AS warehouse_name, COUNT(p.id) AS product_count, SUM(p.quantity) AS total_quantity
    FROM products p
    JOIN warehouses w ON p.warehouse_id = w.id
    GROUP BY w.id
";
$warehouse_report = mysqli_query($conn, $warehouse_report_query);
if ($warehouse_report === false) {
    error_log("Помилка запиту для warehouse_report: " . mysqli_error($conn));
    $warehouse_report = [];
}

// Звіт по замовленнях за місяцями
$order_report_query = "
    SELECT DATE_FORMAT(o.order_date, '%Y-%m') AS month, COUNT(o.id) AS order_count, SUM(o.quantity) AS total_quantity
    FROM orders o
    $where_clause
    GROUP BY month
    ORDER BY month ASC
";
$order_report = mysqli_query($conn, $order_report_query);
if ($order_report === false) {
    error_log("Помилка запиту для order_report: " . mysqli_error($conn));
    $order_report = [];
}

// Звіт по клієнтах
$client_report_query = "
    SELECT c.full_name, COUNT(o.id) AS order_count, SUM(o.quantity) AS total_quantity
    FROM orders o
    JOIN clients c ON o.client_id = c.id
    $where_clause
    GROUP BY c.id
";
$client_report = mysqli_query($conn, $client_report_query);
if ($client_report === false) {
    error_log("Помилка запиту для client_report: " . mysqli_error($conn));
    $client_report = [];
}

// Звіт по фінансах
$finance_report_query = "
    SELECT type, SUM(amount) AS total_amount
    FROM finances
    " . ($date_from || $date_to ? "WHERE created_at BETWEEN '$date_from' AND '$date_to'" : "") . "
    GROUP BY type
";
$finance_report = mysqli_query($conn, $finance_report_query);
if ($finance_report === false) {
    error_log("Помилка запиту для finance_report: " . mysqli_error($conn));
    $finance_report = [];
}

// Дані для графіків
$order_chart_labels = [];
$order_chart_data = [];
if ($order_report) {
    while ($row = mysqli_fetch_assoc($order_report)) {
        $order_chart_labels[] = $row['month'];
        $order_chart_data[] = $row['total_quantity'] ?: 0;
    }
    mysqli_data_seek($order_report, 0); // Повернення курсора для повторного використання
}

$finance_chart_data = ['Доходи' => 0, 'Витрати' => 0];
if ($finance_report) {
    while ($row = mysqli_fetch_assoc($finance_report)) {
        $finance_chart_data[$row['type'] == 'income' ? 'Доходи' : 'Витрати'] = $row['total_amount'] ?: 0;
    }
    mysqli_data_seek($finance_report, 0); // Повернення курсора для повторного використання
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Звіти - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        #orderChart, #financeChart {
            width: 100%;
            max-height: 400px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <header>
        <h1>Звіти</h1>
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
        <h2>Фільтр за датами</h2>
        <form method="GET" class="filter-form">
            <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
            <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
            <button type="submit">Застосувати</button>
        </form>
        <h2>Графік замовлень за місяцями</h2>
        <?php if (empty($order_chart_labels)) { ?>
            <p>Немає даних для відображення графіку замовлень.</p>
        <?php } else { ?>
            <canvas id="orderChart"></canvas>
        <?php } ?>
        <h2>Графік фінансів</h2>
        <canvas id="financeChart"></canvas>
        <h2>Звіт по продуктах за категоріями</h2>
        <button onclick="exportTableToCSV('product_report', 'products_report.csv')">Експорт у CSV</button>
        <table id="product_report">
            <tr>
                <th>Категорія</th>
                <th>Кількість продуктів</th>
                <th>Загальна кількість</th>
            </tr>
            <?php if ($product_report && mysqli_num_rows($product_report) > 0) { while ($row = mysqli_fetch_assoc($product_report)) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                <td><?php echo htmlspecialchars($row['product_count']); ?></td>
                <td><?php echo htmlspecialchars($row['total_quantity']); ?></td>
            </tr>
            <?php } } else { echo "<tr><td colspan='3'>Немає даних.</td></tr>"; } ?>
        </table>
        <h2>Звіт по складах</h2>
        <button onclick="exportTableToCSV('warehouse_report', 'warehouses_report.csv')">Експорт у CSV</button>
        <table id="warehouse_report">
            <tr>
                <th>Склад</th>
                <th>Кількість продуктів</th>
                <th>Загальна кількість</th>
            </tr>
            <?php if ($warehouse_report && mysqli_num_rows($warehouse_report) > 0) { while ($row = mysqli_fetch_assoc($warehouse_report)) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['warehouse_name']); ?></td>
                <td><?php echo htmlspecialchars($row['product_count']); ?></td>
                <td><?php echo htmlspecialchars($row['total_quantity']); ?></td>
            </tr>
            <?php } } else { echo "<tr><td colspan='3'>Немає даних.</td></tr>"; } ?>
        </table>
        <h2>Звіт по замовленнях за місяцями</h2>
        <button onclick="exportTableToCSV('order_report', 'orders_report.csv')">Експорт у CSV</button>
        <table id="order_report">
            <tr>
                <th>Місяць</th>
                <th>Кількість замовлень</th>
                <th>Загальна кількість</th>
            </tr>
            <?php if ($order_report && mysqli_num_rows($order_report) > 0) { while ($row = mysqli_fetch_assoc($order_report)) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['month']); ?></td>
                <td><?php echo htmlspecialchars($row['order_count']); ?></td>
                <td><?php echo htmlspecialchars($row['total_quantity']); ?></td>
            </tr>
            <?php } } else { echo "<tr><td colspan='3'>Немає даних.</td></tr>"; } ?>
        </table>
        <h2>Звіт по клієнтах</h2>
        <button onclick="exportTableToCSV('client_report', 'clients_report.csv')">Експорт у CSV</button>
        <table id="client_report">
            <tr>
                <th>Клієнт</th>
                <th>Кількість замовлень</th>
                <th>Загальна кількість</th>
            </tr>
            <?php if ($client_report && mysqli_num_rows($client_report) > 0) { while ($row = mysqli_fetch_assoc($client_report)) { ?>
            <tr>
                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                <td><?php echo htmlspecialchars($row['order_count']); ?></td>
                <td><?php echo htmlspecialchars($row['total_quantity']); ?></td>
            </tr>
            <?php } } else { echo "<tr><td colspan='3'>Немає даних.</td></tr>"; } ?>
        </table>
        <h2>Звіт по фінансах</h2>
        <button onclick="exportTableToCSV('finance_report', 'finances_report.csv')">Експорт у CSV</button>
        <table id="finance_report">
            <tr>
                <th>Тип</th>
                <th>Загальна сума</th>
            </tr>
            <?php if ($finance_report && mysqli_num_rows($finance_report) > 0) { while ($row = mysqli_fetch_assoc($finance_report)) { ?>
            <tr>
                <td><?php echo $row['type'] == 'income' ? 'Доходи' : 'Витрати'; ?></td>
                <td><?php echo number_format($row['total_amount'], 2); ?> грн</td>
            </tr>
            <?php } } else { echo "<tr><td colspan='2'>Немає даних.</td></tr>"; } ?>
        </table>
    </main>
    <script>
        // Дебагінг даних для графіку замовлень
        console.log('Order Chart Labels:', <?php echo json_encode($order_chart_labels); ?>);
        console.log('Order Chart Data:', <?php echo json_encode($order_chart_data); ?>);

        // Order Chart
        const orderCtx = document.getElementById('orderChart')?.getContext('2d');
        if (orderCtx) {
            new Chart(orderCtx, {
                type: 'bar', // Змінено на стовпчиковий графік
                data: {
                    labels: <?php echo json_encode($order_chart_labels); ?>,
                    datasets: [{
                        label: 'Загальна кількість одиниць',
                        data: <?php echo json_encode($order_chart_data); ?>,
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
        }

        // Finance Chart
        const financeCtx = document.getElementById('financeChart').getContext('2d');
        new Chart(financeCtx, {
            type: 'pie',
            data: {
                labels: ['Доходи', 'Витрати'],
                datasets: [{
                    data: [<?php echo $finance_chart_data['Доходи'] ?: 0; ?>, <?php echo $finance_chart_data['Витрати'] ?: 0; ?>],
                    backgroundColor: ['#4caf50', '#f44336']
                }]
            }
        });

        function exportTableToCSV(tableId, filename) {
            let csv = [];
            let rows = document.querySelectorAll(`#${tableId} tr`);
            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll('td, th');
                for (let j = 0; j < cols.length; j++) {
                    row.push(cols[j].innerText);
                }
                csv.push(row.join(','));
            }
            let csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
            let downloadLink = document.createElement('a');
            downloadLink.download = filename;
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }
    </script>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>