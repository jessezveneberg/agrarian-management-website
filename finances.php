<?php
include 'config.php';
check_role(['admin', 'manager']);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_finance'])) {
        $type = mysqli_real_escape_string($conn, $_POST['type']);
        $amount = (float)$_POST['amount'];
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $reference_id = !empty($_POST['reference_id']) ? (int)$_POST['reference_id'] : NULL;
        $reference_type = mysqli_real_escape_string($conn, $_POST['reference_type']);
        $created_at = mysqli_real_escape_string($conn, $_POST['created_at']);
        $allowed_types = ['order', 'employee', 'supplier', 'general'];
        if (in_array($type, ['income', 'expense']) && $amount > 0 && !empty($description) && in_array($reference_type, $allowed_types)) {
            $query = "INSERT INTO finances (type, amount, description, reference_id, reference_type, created_at) VALUES ('$type', $amount, '$description', " . ($reference_id ? $reference_id : 'NULL') . ", '$reference_type', '$created_at')";
            if (mysqli_query($conn, $query)) {
                log_action($conn, "Додано фінансовий запис: $description");
                echo "<p class='success'>Запис додано!</p>";
            }
        } else {
            echo "<p class='error'>Некоректні дані!</p>";
        }
    } elseif (isset($_POST['delete_finance'])) {
        $id = (int)$_POST['id'];
        $desc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT description FROM finances WHERE id=$id"))['description'];
        $query = "DELETE FROM finances WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            log_action($conn, "Видалено фінансовий запис: $desc");
            echo "<p class='success'>Запис видалено!</p>";
        }
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$type_filter = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : '';
$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'id';
$order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$where = [];
if ($search) $where[] = "description LIKE '%$search%'";
if ($type_filter) $where[] = "type = '$type_filter'";
$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM finances $where_clause");
$total = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total / $limit);

$result = mysqli_query($conn, "SELECT * FROM finances $where_clause ORDER BY $sort $order LIMIT $limit OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Фінанси - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Управління фінансами</h1>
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
            <input type="text" name="search" placeholder="Пошук за описом" value="<?php echo htmlspecialchars($search); ?>">
            <select name="type">
                <option value="">Усі типи</option>
                <option value="income" <?php echo $type_filter == 'income' ? 'selected' : ''; ?>>Доходи</option>
                <option value="expense" <?php echo $type_filter == 'expense' ? 'selected' : ''; ?>>Витрати</option>
            </select>
            <button type="submit">Застосувати</button>
        </form>
        <h2>Додати фінансовий запис</h2>
        <form method="POST">
            <select name="type" required>
                <option value="">Оберіть тип</option>
                <option value="income">Доходи</option>
                <option value="expense">Витрати</option>
            </select>
            <input type="number" step="0.01" name="amount" placeholder="Сума" min="0" required>
            <input type="text" name="description" placeholder="Опис" required>
            <select name="reference_type" required>
                <option value="general">Загальна транзакція</option>
                <option value="order">Замовлення</option>
                <option value="employee">Працівник</option>
                <option value="supplier">Постачальник</option>
            </select>
            <input type="number" name="reference_id" placeholder="ID пов’язаної сутності" min="1">
            <input type="date" name="created_at" required>
            <button type="submit" name="add_finance">Додати</button>
        </form>
        <h2>Список фінансових записів</h2>
        <table class="sortable">
            <tr>
                <th data-sort="id">ID</th>
                <th data-sort="type">Тип</th>
                <th data-sort="amount">Сума</th>
                <th data-sort="description">Опис</th>
                <th data-sort="reference_type">Тип зв’язку</th>
                <th data-sort="reference_id">ID зв’язку</th>
                <th data-sort="created_at">Дата</th>
                <th>Дії</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['type'] == 'income' ? 'Доходи' : 'Витрати'; ?></td>
                <td><?php echo number_format($row['amount'], 2); ?> грн</td>
                <td><?php echo $row['description']; ?></td>
                <td><?php echo ucfirst($row['reference_type']); ?></td>
                <td><?php echo $row['reference_id'] ?: 'Немає'; ?></td>
                <td><?php echo $row['created_at']; ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="delete_finance">Видалити</button>
                    </form>
                </td>
            </tr>
            <?php } ?>
        </table>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type_filter; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" <?php echo $page == $i ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
            <?php } ?>
        </div>
    </main>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>