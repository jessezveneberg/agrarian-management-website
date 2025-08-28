<?php
include 'config.php';
check_role(['admin']);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$user_filter = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$date_from = isset($_GET['date_from']) ? mysqli_real_escape_string($conn, $_GET['date_from']) : '';
$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'created_at';
$order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$where = [];
if ($user_filter) $where[] = "l.user_id = $user_filter";
if ($date_from) $where[] = "DATE(l.created_at) >= '$date_from'";
$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM logs l $where_clause");
$total = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total / $limit);

$result = mysqli_query($conn, "SELECT l.*, u.full_name AS user_name FROM logs l LEFT JOIN users u ON l.user_id = u.id $where_clause ORDER BY $sort $order LIMIT $limit OFFSET $offset");
$users = mysqli_query($conn, "SELECT id, full_name FROM users");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Логи - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Логи дій</h1>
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
        <h2>Фільтри</h2>
        <form method="GET" class="filter-form">
            <select name="user">
                <option value="0">Усі користувачі</option>
                <?php while ($user = mysqli_fetch_assoc($users)) { ?>
                    <option value="<?php echo $user['id']; ?>" <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>><?php echo $user['full_name']; ?></option>
                <?php } ?>
            </select>
            <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
            <button type="submit">Застосувати</button>
        </form>
        <h2>Список логів</h2>
        <table class="sortable">
            <tr>
                <th data-sort="id">ID</th>
                <th data-sort="user_name">Користувач</th>
                <th data-sort="action">Дія</th>
                <th data-sort="created_at">Дата</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['user_name'] ?: 'Система'; ?></td>
                <td><?php echo $row['action']; ?></td>
                <td><?php echo $row['created_at']; ?></td>
            </tr>
            <?php } ?>
        </table>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>&user=<?php echo $user_filter; ?>&date_from=<?php echo $date_from; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" <?php echo $page == $i ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
            <?php } ?>
        </div>
    </main>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>