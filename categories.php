<?php
include 'config.php';
check_role(['admin', 'manager']);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && verify_csrf_token($_POST['csrf_token'])) {
    if (isset($_POST['add_category'])) {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        if (!empty($name)) {
            $query = "INSERT INTO categories (name) VALUES ('$name')";
            if (mysqli_query($conn, $query)) {
                log_action($conn, "Додано категорію: $name");
                echo "<p class='success'>Категорію додано!</p>";
            }
        } else {
            echo "<p class='error'>Назва категорії не може бути порожньою!</p>";
        }
    } elseif (isset($_POST['delete_category'])) {
        $id = (int)$_POST['id'];
        $name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM categories WHERE id=$id"))['name'];
        $query = "DELETE FROM categories WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            log_action($conn, "Видалено категорію: $name");
            echo "<p class='success'>Категорію видалено!</p>";
        }
    } elseif (isset($_POST['edit_category'])) {
        $id = (int)$_POST['id'];
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        if (!empty($name)) {
            $query = "UPDATE categories SET name='$name' WHERE id=$id";
            if (mysqli_query($conn, $query)) {
                log_action($conn, "Оновлено категорію: $name");
                echo "<p class='success'>Категорію оновлено!</p>";
            }
        } else {
            echo "<p class='error'>Назва категорії не може бути порожньою!</p>";
        }
    }
}

$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'id';
$order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM categories");
$total = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total / $limit);

$result = mysqli_query($conn, "SELECT * FROM categories ORDER BY $sort $order LIMIT $limit OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Категорії - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Управління категоріями</h1>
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
        <h2>Додати категорію</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="text" name="name" placeholder="Назва категорії" required>
            <button type="submit" name="add_category">Додати</button>
        </form>
        <h2>Список категорій</h2>
        <table class="sortable">
            <tr>
                <th data-sort="id">ID</th>
                <th data-sort="name">Назва</th>
                <th>Дії</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['name']; ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <input type="text" name="name" value="<?php echo $row['name']; ?>" required>
                        <button type="submit" name="edit_category">Редагувати</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="delete_category">Видалити</button>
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