<?php
include 'config.php';
check_role(['admin', 'manager']);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && verify_csrf_token($_POST['csrf_token'])) {
    if (isset($_POST['add_order'])) {
        $client_id = (int)$_POST['client_id'];
        $quantity = (int)$_POST['quantity'];
        $order_date = mysqli_real_escape_string($conn, $_POST['order_date']);
        $user_id = (int)$_SESSION['user_id'];
        if ($client_id > 0 && $quantity > 0) {
            $query = "INSERT INTO orders (client_id, user_id, quantity, order_date) VALUES ($client_id, $user_id, $quantity, '$order_date')";
            if (mysqli_query($conn, $query)) {
                $order_id = mysqli_insert_id($conn);
                // Додамо можливість прив’язки працівника (опціонально)
                if (isset($_POST['employee_id']) && (int)$_POST['employee_id'] > 0) {
                    $employee_id = (int)$_POST['employee_id'];
                    mysqli_query($conn, "INSERT INTO order_employees (order_id, employee_id) VALUES ($order_id, $employee_id)");
                }
                log_action($conn, "Додано замовлення: клієнт ID $client_id");
                echo "<p class='success'>Замовлення додано!</p>";
            }
        } else {
            echo "<p class='error'>Некоректні дані!</p>";
        }
    } elseif (isset($_POST['delete_order'])) {
        $id = (int)$_POST['id'];
        $query = "DELETE FROM orders WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            // Видалення пов’язаних записів у order_employees
            mysqli_query($conn, "DELETE FROM order_employees WHERE order_id = $id");
            log_action($conn, "Видалено замовлення: ID $id");
            echo "<p class='success'>Замовлення видалено!</p>";
        }
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$client_filter = isset($_GET['client']) ? (int)$_GET['client'] : 0;
$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'id';
$order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$where = [];
if ($search) $where[] = "c.full_name LIKE '%$search%'";
if ($client_filter) $where[] = "o.client_id = $client_filter";
$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders o JOIN clients c ON o.client_id = c.id $where_clause");
if ($total_query === false) {
    $total = 0;
    error_log("Помилка запиту для total_query: " . mysqli_error($conn));
} else {
    $total = mysqli_fetch_assoc($total_query)['total'] ?? 0;
}
$total_pages = ceil($total / $limit);

$clients = mysqli_query($conn, "SELECT * FROM clients");
$employees = mysqli_query($conn, "SELECT * FROM employees");
$orders = mysqli_query($conn, "SELECT o.*, c.full_name AS client_name, u.full_name AS user_name FROM orders o JOIN clients c ON o.client_id = c.id JOIN users u ON o.user_id = u.id $where_clause ORDER BY $sort $order LIMIT $limit OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Замовлення - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Управління замовленнями</h1>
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
        <h2>Фільтри та пошук</h2>
        <form method="GET" class="filter-form">
            <input type="text" name="search" placeholder="Пошук за клієнтом" value="<?php echo htmlspecialchars($search); ?>">
            <select name="client">
                <option value="0">Усі клієнти</option>
                <?php while ($cl = mysqli_fetch_assoc($clients)) { ?>
                    <option value="<?php echo $cl['id']; ?>" <?php echo $client_filter == $cl['id'] ? 'selected' : ''; ?>><?php echo $cl['full_name']; ?></option>
                <?php } ?>
            </select>
            <button type="submit">Застосувати</button>
        </form>
        <h2>Додати замовлення</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <select name="client_id" required>
                <option value="">Оберіть клієнта</option>
                <?php mysqli_data_seek($clients, 0); while ($client = mysqli_fetch_assoc($clients)) { ?>
                    <option value="<?php echo $client['id']; ?>"><?php echo $client['full_name']; ?></option>
                <?php } ?>
            </select>
            <select name="employee_id">
                <option value="">Оберіть працівника (опціонально)</option>
                <?php while ($emp = mysqli_fetch_assoc($employees)) { ?>
                    <option value="<?php echo $emp['id']; ?>"><?php echo $emp['full_name']; ?></option>
                <?php } ?>
            </select>
            <input type="number" name="quantity" placeholder="Кількість" min="1" required>
            <input type="date" name="order_date" required>
            <button type="submit" name="add_order">Додати</button>
        </form>
        <h2>Список замовлень</h2>
        <table class="sortable">
            <tr>
                <th data-sort="id">ID</th>
                <th data-sort="client_name">Клієнт</th>
                <th data-sort="user_name">Користувач</th>
                <th data-sort="quantity">Кількість</th>
                <th data-sort="order_date">Дата</th>
                <th>Дії</th>
            </tr>
            <?php
            if ($orders) {
                while ($row = mysqli_fetch_assoc($orders)) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['client_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['user_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['order_date']) . "</td>";
                    echo "<td>";
                    echo "<form method='POST' style='display:inline;'>";
                    echo "<input type='hidden' name='csrf_token' value='" . generate_csrf_token() . "'>";
                    echo "<input type='hidden' name='id' value='" . $row['id'] . "'>";
                    echo "<button type='submit' name='delete_order'>Видалити</button>";
                    echo "</form>";
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6'>Немає даних про замовлення.</td></tr>";
            }
            ?>
        </table>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&client=<?php echo $client_filter; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" <?php echo $page == $i ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
            <?php } ?>
        </div>
    </main>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>