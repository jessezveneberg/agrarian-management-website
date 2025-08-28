<?php
include 'config.php';
check_role(['admin', 'manager']);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && verify_csrf_token($_POST['csrf_token'])) {
    if (isset($_POST['add_client'])) {
        $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $phone = mysqli_real_escape_string($conn, $_POST['phone']);
        if (!empty($full_name) && !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $check = mysqli_query($conn, "SELECT id FROM clients WHERE email='$email'");
            if (mysqli_num_rows($check) == 0) {
                $query = "INSERT INTO clients (full_name, email, phone) VALUES ('$full_name', '$email', '$phone')";
                if (mysqli_query($conn, $query)) {
                    log_action($conn, "Додано клієнта: $full_name");
                    echo "<p class='success'>Клієнта додано!</p>";
                }
            } else {
                echo "<p class='error'>Email вже використовується!</p>";
            }
        } else {
            echo "<p class='error'>Некоректні дані!</p>";
        }
    } elseif (isset($_POST['delete_client'])) {
        $id = (int)$_POST['id'];
        $name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name FROM clients WHERE id=$id"))['full_name'];
        $query = "DELETE FROM clients WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            log_action($conn, "Видалено клієнта: $name");
            echo "<p class='success'>Клієнта видалено!</p>";
        }
    } elseif (isset($_POST['edit_client'])) {
        $id = (int)$_POST['id'];
        $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $phone = mysqli_real_escape_string($conn, $_POST['phone']);
        if (!empty($full_name) && !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $check = mysqli_query($conn, "SELECT id FROM clients WHERE email='$email' AND id != $id");
            if (mysqli_num_rows($check) == 0) {
                $query = "UPDATE clients SET full_name='$full_name', email='$email', phone='$phone' WHERE id=$id";
                if (mysqli_query($conn, $query)) {
                    log_action($conn, "Оновлено клієнта: $full_name");
                    echo "<p class='success'>Клієнта оновлено!</p>";
                }
            } else {
                echo "<p class='error'>Email вже використовується!</p>";
            }
        } else {
            echo "<p class='error'>Некоректні дані!</p>";
        }
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'id';
$order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$where = $search ? "WHERE full_name LIKE '%$search%' OR email LIKE '%$search%'" : '';

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM clients $where");
$total = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total / $limit);

$result = mysqli_query($conn, "SELECT * FROM clients $where ORDER BY $sort $order LIMIT $limit OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Клієнти - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Управління клієнтами</h1>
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
        <h2>Пошук клієнтів</h2>
        <form method="GET" class="filter-form">
            <input type="text" name="search" placeholder="Пошук за ПІБ або email" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Шукати</button>
        </form>
        <h2>Додати клієнта</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="text" name="full_name" placeholder="ПІБ" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="phone" placeholder="Телефон">
            <button type="submit" name="add_client">Додати</button>
        </form>
        <h2>Список клієнтів</h2>
        <table class="sortable">
            <tr>
                <th data-sort="id">ID</th>
                <th data-sort="full_name">ПІБ</th>
                <th data-sort="email">Email</th>
                <th data-sort="phone">Телефон</th>
                <th>Дії</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['full_name']; ?></td>
                <td><?php echo $row['email']; ?></td>
                <td><?php echo $row['phone']; ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <input type="text" name="full_name" value="<?php echo $row['full_name']; ?>" required>
                        <input type="email" name="email" value="<?php echo $row['email']; ?>" required>
                        <input type="text" name="phone" value="<?php echo $row['phone']; ?>">
                        <button type="submit" name="edit_client">Редагувати</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="delete_client">Видалити</button>
                    </form>
                </td>
            </tr>
            <?php } ?>
        </table>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" <?php echo $page == $i ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
            <?php } ?>
        </div>
    </main>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>