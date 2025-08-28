<?php
include 'config.php';
check_role(['admin', 'manager']);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && verify_csrf_token($_POST['csrf_token'])) {
    if (isset($_POST['add_warehouse'])) {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $location = mysqli_real_escape_string($conn, $_POST['location']);
        if (!empty($name) && !empty($location)) {
            $query = "INSERT INTO warehouses (name, location) VALUES ('$name', '$location')";
            if (mysqli_query($conn, $query)) {
                log_action($conn, "Додано склад: $name");
                echo "<p class='success'>Склад додано!</p>";
            }
        } else {
            echo "<p class='error'>Усі поля обов’язкові!</p>";
        }
    } elseif (isset($_POST['delete_warehouse'])) {
        $id = (int)$_POST['id'];
        $name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM warehouses WHERE id=$id"))['name'];
        $query = "DELETE FROM warehouses WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            log_action($conn, "Видалено склад: $name");
            echo "<p class='success'>Склад видалено!</p>";
        }
    } elseif (isset($_POST['edit_warehouse'])) {
        $id = (int)$_POST['id'];
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $location = mysqli_real_escape_string($conn, $_POST['location']);
        if (!empty($name) && !empty($location)) {
            $query = "UPDATE warehouses SET name='$name', location='$location' WHERE id=$id";
            if (mysqli_query($conn, $query)) {
                log_action($conn, "Оновлено склад: $name");
                echo "<p class='success'>Склад оновлено!</p>";
            }
        } else {
            echo "<p class='error'>Усі поля обов’язкові!</p>";
        }
    }
}

$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'id';
$order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM warehouses");
$total = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total / $limit);

$result = mysqli_query($conn, "SELECT * FROM warehouses ORDER BY $sort $order LIMIT $limit OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Склади - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Управління складами</h1>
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
        <h2>Додати склад</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="text" name="name" placeholder="Назва складу" required>
            <input type="text" name="location" placeholder="Місцезнаходження" required>
            <button type="submit" name="add_warehouse">Додати</button>
        </form>
        <h2>Список складів</h2>
        <table class="sortable">
            <tr>
                <th data-sort="id">ID</th>
                <th data-sort="name">Назва</th>
                <th data-sort="location">Місцезнаходження</th>
                <th>Дії</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['name']; ?></td>
                <td><?php echo $row['location']; ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <input type="text" name="name" value="<?php echo $row['name']; ?>" required>
                        <input type="text" name="location" value="<?php echo $row['location']; ?>" required>
                        <button type="submit" name="edit_warehouse">Редагувати</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="delete_warehouse">Видалити</button>
                    </form>
                </td>
            </tr>
            <?php } ?>
        </table>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" <?php echo $page == $i ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
            <?php } ?>
        </div>
    </main>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>