<?php
include 'config.php';
check_role(['admin', 'manager']);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && verify_csrf_token($_POST['csrf_token'])) {
    if (isset($_POST['add_employee'])) {
        $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
        $position = mysqli_real_escape_string($conn, $_POST['position']);
        $salary = (float)$_POST['salary'];
        if ($salary >= 0) {
            $query = "INSERT INTO employees (full_name, position, salary) VALUES ('$full_name', '$position', $salary)";
            if (mysqli_query($conn, $query)) {
                log_action($conn, "Додано працівника: $full_name");
                echo "<p class='success'>Працівника додано!</p>";
            }
        } else {
            echo "<p class='error'>Некоректна зарплата!</p>";
        }
    } elseif (isset($_POST['delete_employee'])) {
        $id = (int)$_POST['id'];
        $name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name FROM employees WHERE id=$id"))['full_name'];
        $query = "DELETE FROM employees WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            log_action($conn, "Видалено працівника: $name");
            echo "<p class='success'>Працівника видалено!</p>";
        }
    } elseif (isset($_POST['edit_employee'])) {
        $id = (int)$_POST['id'];
        $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
        $position = mysqli_real_escape_string($conn, $_POST['position']);
        $salary = (float)$_POST['salary'];
        if ($salary >= 0) {
            $query = "UPDATE employees SET full_name='$full_name', position='$position', salary=$salary WHERE id=$id";
            if (mysqli_query($conn, $query)) {
                log_action($conn, "Оновлено працівника: $full_name");
                echo "<p class='success'>Працівника оновлено!</p>";
            }
        } else {
            echo "<p class='error'>Некоректна зарплата!</p>";
        }
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$position_filter = isset($_GET['position']) ? mysqli_real_escape_string($conn, $_GET['position']) : '';
$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'id';
$order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$where = [];
if ($search) $where[] = "(full_name LIKE '%$search%' OR position LIKE '%$search%')";
if ($position_filter) $where[] = "position = '$position_filter'";
$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM employees $where_clause");
$total = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total / $limit);

$result = mysqli_query($conn, "SELECT * FROM employees $where_clause ORDER BY $sort $order LIMIT $limit OFFSET $offset");
$positions = mysqli_query($conn, "SELECT DISTINCT position FROM employees");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Працівники - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Управління працівниками</h1>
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
            <input type="text" name="search" placeholder="Пошук за ПІБ або посадою" value="<?php echo htmlspecialchars($search); ?>">
            <select name="position">
                <option value="">Усі посади</option>
                <?php while ($pos = mysqli_fetch_assoc($positions)) { ?>
                    <option value="<?php echo $pos['position']; ?>" <?php echo $position_filter == $pos['position'] ? 'selected' : ''; ?>><?php echo $pos['position']; ?></option>
                <?php } ?>
            </select>
            <button type="submit">Застосувати</button>
        </form>
        <h2>Додати працівника</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="text" name="full_name" placeholder="ПІБ" required>
            <input type="text" name="position" placeholder="Посада" required>
            <input type="number" step="0.01" name="salary" placeholder="Зарплата" min="0" required>
            <button type="submit" name="add_employee">Додати</button>
        </form>
        <h2>Список працівників</h2>
        <table class="sortable">
            <tr>
                <th data-sort="id">ID</th>
                <th data-sort="full_name">ПІБ</th>
                <th data-sort="position">Посада</th>
                <th data-sort="salary">Зарплата</th>
                <th>Дії</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['full_name']; ?></td>
                <td><?php echo $row['position']; ?></td>
                <td><?php echo $row['salary']; ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <input type="text" name="full_name" value="<?php echo $row['full_name']; ?>" required>
                        <input type="text" name="position" value="<?php echo $row['position']; ?>" required>
                        <input type="number" step="0.01" name="salary" value="<?php echo $row['salary']; ?>" min="0" required>
                        <button type="submit" name="edit_employee">Редагувати</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="delete_employee">Видалити</button>
                    </form>
                </td>
            </tr>
            <?php } ?>
        </table>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&position=<?php echo urlencode($position_filter); ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" <?php echo $page == $i ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
            <?php } ?>
        </div>
    </main>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>