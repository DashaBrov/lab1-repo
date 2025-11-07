<?php
$message = "";
$product = [
    'id' => '',
    'article_number' => '',
    'name' => '',
    'description' => '',
    'category_id' => '',
    'manufacturer_id' => '',
    'supplier_id' => '',
    'price' => '',
    'unit' => 'шт.',
    'stock_quantity' => '0',
    'discount' => '0',
    'image_path' => ''
];

$action = $_GET['action'] ?? '';
$product_id = $_GET['id'] ?? 0;

// Получение списков для выпадающих списков
$categories = [];
$categories_result = $conn->query("SELECT id, name FROM categories ORDER BY name");
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row;
}

$manufacturers = [];
$manufacturers_result = $conn->query("SELECT id, name FROM manufacturers ORDER BY name");
while ($row = $manufacturers_result->fetch_assoc()) {
    $manufacturers[] = $row;
}

$suppliers = [];
$suppliers_result = $conn->query("SELECT id, name FROM suppliers ORDER BY name");
while ($row = $suppliers_result->fetch_assoc()) {
    $suppliers[] = $row;
}

// Редактирование существующего товара
if ($action == 'edit' && $product_id > 0) {
    $result = $conn->query("SELECT * FROM products WHERE id = $product_id");
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
    } else {
        $message = "Товар не найден!";
    }
}

// Обработка формы
if ($_POST) {
    $article_number = $conn->real_escape_string($_POST['article_number']);
    $name = $conn->real_escape_string($_POST['name']);
    $description = $conn->real_escape_string($_POST['description']);
    $category_id = intval($_POST['category_id']);
    $manufacturer_id = intval($_POST['manufacturer_id']);
    $supplier_id = intval($_POST['supplier_id']);
    $price = floatval($_POST['price']);
    $unit = $conn->real_escape_string($_POST['unit']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $discount = floatval($_POST['discount']);
    
    // Валидация
    if ($price < 0) {
        $message = "Цена не может быть отрицательной!";
    } elseif ($stock_quantity < 0) {
        $message = "Количество не может быть отрицательным!";
    } elseif ($discount < 0 || $discount > 100) {
        $message = "Скидка должна быть от 0 до 100%!";
    } else {
        if ($action == 'add') {
            // Проверяем уникальность артикула
            $check_query = "SELECT id FROM products WHERE article_number = '$article_number'";
            $check_result = $conn->query($check_query);
            if ($check_result->num_rows > 0) {
                $message = "Товар с таким артикулом уже существует!";
            } else {
                // Добавление нового товара
                $query = "INSERT INTO products (article_number, name, description, category_id, manufacturer_id, supplier_id, price, unit, stock_quantity, discount) 
                         VALUES ('$article_number', '$name', '$description', $category_id, $manufacturer_id, $supplier_id, $price, '$unit', $stock_quantity, $discount)";
                
                if ($conn->query($query)) {
                    $message = "Товар успешно добавлен!";
                    $product_id = $conn->insert_id;
                    $action = 'edit';
                    // Обновляем данные товара для формы
                    $product = [
                        'article_number' => $article_number,
                        'name' => $name,
                        'description' => $description,
                        'category_id' => $category_id,
                        'manufacturer_id' => $manufacturer_id,
                        'supplier_id' => $supplier_id,
                        'price' => $price,
                        'unit' => $unit,
                        'stock_quantity' => $stock_quantity,
                        'discount' => $discount
                    ];
                } else {
                    $message = "Ошибка при добавлении товара: " . $conn->error;
                }
            }
        } else {
            // Обновление существующего товара
            $query = "UPDATE products SET 
                     article_number = '$article_number',
                     name = '$name',
                     description = '$description',
                     category_id = $category_id,
                     manufacturer_id = $manufacturer_id,
                     supplier_id = $supplier_id,
                     price = $price,
                     unit = '$unit',
                     stock_quantity = $stock_quantity,
                     discount = $discount
                     WHERE id = $product_id";
            
            if ($conn->query($query)) {
                $message = "Товар успешно обновлен!";
            } else {
                $message = "Ошибка при обновлении товара: " . $conn->error;
            }
        }
    }
}

// Удаление товара
if (isset($_GET['delete']) && $product_id > 0) {
    // Проверяем, есть ли товар в заказах
    $check_query = "SELECT COUNT(*) as order_count FROM orders WHERE article_numbers LIKE '%{$product['article_number']}%'";
    $check_result = $conn->query($check_query);
    $order_count = $check_result->fetch_assoc()['order_count'];
    
    if ($order_count > 0) {
        $message = "Нельзя удалить товар, который присутствует в заказах!";
    } else {
        $delete_query = "DELETE FROM products WHERE id = $product_id";
        if ($conn->query($delete_query)) {
            header("Location: index.php?page=products");
            exit();
        } else {
            $message = "Ошибка при удалении товара: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $action == 'add' ? 'Добавление' : 'Редактирование'; ?> товара - ООО "Обувь"</title>
    <style>
        body {
            font-family: 'Times New Roman', serif;
            margin: 0;
            padding: 0;
            background-color: #FFFFFF;
        }
        .header {
            background-color: #7FFF00;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #2E8B57;
        }
        .user-info {
            text-align: right;
        }
        .nav-buttons {
            margin-top: 10px;
        }
        .btn {
            background-color: #00FA9A;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 10px;
            text-decoration: none;
            color: #000;
            display: inline-block;
        }
        .btn:hover {
            background-color: #2E8B57;
            color: #fff;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        
        .container {
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea {
            height: 100px;
            resize: vertical;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .form-actions {
            margin-top: 30px;
            text-align: center;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">ООО "Обувь" - <?php echo $action == 'add' ? 'Добавление' : 'Редактирование'; ?> товара</div>
        <div class="user-info">
            <div>Пользователь: <?php echo htmlspecialchars($_SESSION['user_full_name']); ?></div>
            <div class="nav-buttons">
                <a href="index.php?page=products" class="btn">Товары</a>
                <a href="index.php?page=orders" class="btn">Заказы</a>
                <a href="index.php?logout=1" class="btn">Выйти</a>
            </div>
        </div>
    </div>

    <div class="container">
        <h1><?php echo $action == 'add' ? 'Добавление нового товара' : 'Редактирование товара'; ?></h1>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, 'Ошибка') !== false ? 'error' : ''; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <div class="form-row">
                <div class="form-group">
                    <label for="article_number">Артикул:</label>
                    <input type="text" id="article_number" name="article_number" 
                           value="<?php echo htmlspecialchars($product['article_number']); ?>" required 
                           <?php echo $action == 'edit' ? 'readonly' : ''; ?>>
                </div>
                
                <div class="form-group">
                    <label for="name">Название товара:</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Описание товара:</label>
                <textarea id="description" name="description"><?php echo htmlspecialchars($product['description']); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="category_id">Категория:</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Выберите категорию</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" 
                                <?php echo ($product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="manufacturer_id">Производитель:</label>
                    <select id="manufacturer_id" name="manufacturer_id" required>
                        <option value="">Выберите производителя</option>
                        <?php foreach ($manufacturers as $manufacturer): ?>
                            <option value="<?php echo $manufacturer['id']; ?>" 
                                <?php echo ($product['manufacturer_id'] == $manufacturer['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($manufacturer['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="supplier_id">Поставщик:</label>
                    <select id="supplier_id" name="supplier_id" required>
                        <option value="">Выберите поставщика</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo $supplier['id']; ?>" 
                                <?php echo ($product['supplier_id'] == $supplier['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($supplier['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="unit">Единица измерения:</label>
                    <input type="text" id="unit" name="unit" value="<?php echo htmlspecialchars($product['unit']); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="price">Цена (руб.):</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" 
                           value="<?php echo htmlspecialchars($product['price']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="stock_quantity">Количество на складе:</label>
                    <input type="number" id="stock_quantity" name="stock_quantity" min="0" 
                           value="<?php echo htmlspecialchars($product['stock_quantity']); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="discount">Скидка (%):</label>
                <input type="number" id="discount" name="discount" step="0.01" min="0" max="100" 
                       value="<?php echo htmlspecialchars($product['discount']); ?>" required>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn">Сохранить</button>
                <a href="index.php?page=products" class="btn">Отмена</a>
                
                <?php if ($action == 'edit'): ?>
                    <a href="index.php?page=product_edit&action=edit&id=<?php echo $product_id; ?>&delete=1" 
                       class="btn btn-danger" 
                       onclick="return confirm('Вы уверены, что хотите удалить этот товар?')">
                       Удалить товар
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</body>
</html>