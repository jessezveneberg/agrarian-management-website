<?php
include 'config.php';
check_role(['admin', 'manager']);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && verify_csrf_token($_POST['csrf_token'])) {
    if (isset($_POST['add_product'])) {
        $warehouse_id = (int)$_POST['warehouse_id'];
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $quantity = (int)$_POST['quantity'];
        $price = (float)$_POST['price'];
        $category_id = (int)$_POST['category_id']; // Для проміжної таблиці
        if ($warehouse_id > 0 && $quantity >= 0 && $price >= 0 && $category_id > 0) {
            $query = "INSERT INTO products (warehouse_id, name, quantity, price) VALUES ($warehouse_id, '$name', $quantity, $price)";
            if (mysqli_query($conn, $query)) {
                $product_id = mysqli_insert_id($conn);
                // Додавання зв’язку з категорією через product_categories
                $category_query = "INSERT INTO product_categories (product_id, category_id) VALUES ($product_id, $category_id)";
                if (mysqli_query($conn, $category_query)) {
                    log_action($conn, "Додано продукт: $name");
                    echo "<p class='success'>Продукт додано!</p>";
                } else {
                    echo "<p class='error'>Помилка при прив’язці до категорії!</p>";
                }
            } else {
                echo "<p class='error'>Некоректні дані!</p>";
            }
        } else {
            echo "<p class='error'>Некоректні дані!</p>";
        }
    } elseif (isset($_POST['delete_product'])) {
        $id = (int)$_POST['id'];
        $name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM products WHERE id=$id"))['name'];
        $query = "DELETE FROM products WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            // Видалення пов’язаних записів у product_categories
            mysqli_query($conn, "DELETE FROM product_categories WHERE product_id = $id");
            log_action($conn, "Видалено продукт: $name");
            echo "<p class='success'>Продукт видалено!</p>";
        }
    } elseif (isset($_POST['edit_product'])) {
        $id = (int)$_POST['id'];
        $warehouse_id = (int)$_POST['warehouse_id'];
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $quantity = (int)$_POST['quantity'];
        $price = (float)$_POST['price'];
        $category_id = (int)$_POST['category_id']; // Оновлення категорії через проміжну таблицю
        if ($warehouse_id > 0 && $quantity >= 0 && $price >= 0) {
            $query = "UPDATE products SET warehouse_id=$warehouse_id, name='$name', quantity=$quantity, price=$price WHERE id=$id";
            if (mysqli_query($conn, $query)) {
                // Оновлення або вставка зв’язку з категорією
                mysqli_query($conn, "DELETE FROM product_categories WHERE product_id = $id");
                $category_query = "INSERT INTO product_categories (product_id, category_id) VALUES ($id, $category_id)";
                if (mysqli_query($conn, $category_query)) {
                    log_action($conn, "Оновлено продукт: $name");
                    echo "<p class='success'>Продукт оновлено!</p>";
                } else {
                    echo "<p class='error'>Помилка при оновленні категорії!</p>";
                }
            } else {
                echo "<p class='error'>Некоректні дані!</p>";
            }
        } else {
            echo "<p class='error'>Некоректні дані!</p>";
        }
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$warehouse_filter = isset($_GET['warehouse']) ? (int)$_GET['warehouse'] : 0;
$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'id';
$order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$where = [];
if ($search) $where[] = "p.name LIKE '%$search%'";
if ($warehouse_filter) $where[] = "p.warehouse_id = $warehouse_filter";
$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM products p JOIN product_categories pc ON p.id = pc.product_id JOIN categories c ON pc.category_id = c.id $where_clause");
$total = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total / $limit);

$query = "SELECT p.*, w.name AS warehouse_name, c.name AS category_name FROM products p 
          JOIN warehouses w ON p.warehouse_id = w.id 
          JOIN product_categories pc ON p.id = pc.product_id 
          JOIN categories c ON pc.category_id = c.id 
          $where_clause ORDER BY $sort $order LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);
$warehouses = mysqli_query($conn, "SELECT * FROM warehouses");
$categories = mysqli_query($conn, "SELECT * FROM categories");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Продукти - АгроСистема</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Управління продуктами</h1>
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
            <input type="text" name="search" placeholder="Пошук за назвою продукту" value="<?php echo htmlspecialchars($search); ?>">
            <select name="warehouse">
                <option value="0">Усі склади</option>
                <?php while ($wh = mysqli_fetch_assoc($warehouses)) { ?>
                    <option value="<?php echo $wh['id']; ?>" <?php echo $warehouse_filter == $wh['id'] ? 'selected' : ''; ?>><?php echo $wh['name']; ?></option>
                <?php } ?>
            </select>
            <button type="submit">Застосувати</button>
        </form>
        <h2>Додати продукт</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <select name="warehouse_id" required>
                <option value="">Оберіть склад</option>
                <?php mysqli_data_seek($warehouses, 0); while ($wh = mysqli_fetch_assoc($warehouses)) { ?>
                    <option value="<?php echo $wh['id']; ?>"><?php echo $wh['name']; ?></option>
                <?php } ?>
            </select>
            <select name="category_id" required>
                <option value="">Оберіть категорію</option>
                <?php while ($cat = mysqli_fetch_assoc($categories)) { ?>
                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                <?php } ?>
            </select>
            <input type="text" name="name" placeholder="Назва продукту" required>
            <input type="number" name="quantity" placeholder="Кількість" min="0" required>
            <input type="number" step="0.01" name="price" placeholder="Ціна" min="0" required>
            <button type="submit" name="add_product">Додати</button>
        </form>
        <h2>Список продуктів</h2>
        <table class="sortable">
            <tr>
                <th data-sort="id">ID</th>
                <th data-sort="category_name">Категорія</th>
                <th data-sort="warehouse_name">Склад</th>
                <th data-sort="name">Назва</th>
                <th data-sort="quantity">Кількість</th>
                <th data-sort="price">Ціна</th>
                <th>Дії</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['category_name']; ?></td>
                <td><?php echo $row['warehouse_name']; ?></td>
                <td><?php echo $row['name']; ?></td>
                <td><?php echo $row['quantity']; ?></td>
                <td><?php echo $row['price']; ?> грн</td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <select name="warehouse_id" required>
                            <?php mysqli_data_seek($warehouses, 0); while ($wh = mysqli_fetch_assoc($warehouses)) { ?>
                                <option value="<?php echo $wh['id']; ?>" <?php echo $wh['id'] == $row['warehouse_id'] ? 'selected' : ''; ?>><?php echo $wh['name']; ?></option>
                            <?php } ?>
                        </select>
                        <select name="category_id" required>
                            <?php mysqli_data_seek($categories, 0); while ($cat = mysqli_fetch_assoc($categories)) { ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $row['category_id'] ? 'selected' : ''; ?>><?php echo $cat['name']; ?></option>
                            <?php } ?>
                        </select>
                        <input type="text" name="name" value="<?php echo $row['name']; ?>" required>
                        <input type="number" name="quantity" value="<?php echo $row['quantity']; ?>" min="0" required>
                        <input type="number" step="0.01" name="price" value="<?php echo $row['price']; ?>" min="0" required>
                        <button type="submit" name="edit_product">Редагувати</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="delete_product">Видалити</button>
                    </form>
                </td>
            </tr>
            <?php } ?>
        </table>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&warehouse=<?php echo $warehouse_filter; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" <?php echo $page == $i ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
            <?php } ?>
        </div>
    </main>
    <script src="script.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>