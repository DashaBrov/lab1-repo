<?php
$message = "";
$order = [
    'id' => '',
    'order_number' => '',
    'article_numbers' => '',
    'order_date' => date('Y-m-d'),
    'delivery_date' => '',
    'pickup_point_id' => '',
    'customer_name' => '',
    'receive_code' => '',
    'status' => 'Новый'
];

$action = $_GET['action'] ?? '';
$order_id = $_GET['id'] ?? 0;

// Получение списка пунктов выдачи
$pickup_points = [];
$pickup_result = $conn->query("SELECT id, address FROM pickup_points ORDER BY id");
while ($row = $pickup_result->fetch_assoc()) {
    $pickup_points[] = $row;
}

// Получение списка товаров для подсказок
$products = [];
$products_result = $conn->query("SELECT article_number, name FROM products ORDER BY article_number");
while ($row = $products_result->fetch_assoc()) {
    $products[] = $row;
}

// Редактирование существующего заказа
if ($action == 'edit' && $order_id > 0) {
    $result = $conn->query("SELECT * FROM orders WHERE id = $order_id");
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
    } else {
        $message = "Заказ не найден!";
    }
}

// Обработка формы
if ($_POST) {
    $order_number = $conn->real_escape_string($_POST['order_number']);
    $article_numbers = $conn->real_escape_string($_POST['article_numbers']);
    $order_date = $conn->real_escape_string($_POST['order_date']);
    $delivery_date = $conn->real_escape_string($_POST['delivery_date']);
    $pickup_point_id = intval($_POST['pickup_point_id']);
    $customer_name = $conn->real_escape_string($_POST['customer_name']);
    $receive_code = $conn->real_escape_string($_POST['receive_code']);
    $status = $conn->real_escape_string($_POST['status']);
    
    if ($action == 'add') {
        // Проверяем уникальность номера заказа
        $check_query = "SELECT id FROM orders WHERE order_number = '$order_number'";
        $check_result = $conn->query($check_query);
        if ($check_result->num_rows > 0) {
            $message = "Заказ с таким номером уже существует!";
        } else {
            // Добавление нового заказа
            $query = "INSERT INTO orders (order_number, article_numbers, order_date, delivery_date, pickup_point_id, customer_name, receive_code, status) 
                     VALUES ('$order_number', '$article_numbers', '$order_date', '$delivery_date', $pickup_point_id, '$customer_name', '$receive_code', '$status')";
        }
    } else {
        // Обновление существующего заказа
        $query = "UPDATE orders SET 
                 order_number = '$order_number',
                 article_numbers = '$article_numbers',
                 order_date = '$order_date',
                 delivery_date = '$delivery_date',
                 pickup_point_id = $pickup_point_id,
                 customer_name = '$customer_name',
                 receive_code = '$receive_code',
                 status = '$status'
                 WHERE id = $order_id";
    }
    
    if (!isset($message) || empty($message)) {
        if ($conn->query($query)) {
            $message = "Заказ успешно " . ($action == 'add' ? 'добавлен' : 'обновлен') . "!";
            if ($action == 'add') {
                $order_id = $conn->insert_id;
                $action = 'edit';
            }
        } else {
            $message = "Ошибка при сохранении заказа: " . $conn->error;
        }
    }
}

// Удаление заказа
if (isset($_GET['delete']) && $order_id > 0) {
    $delete_query = "DELETE FROM orders WHERE id = $order_id";
    if ($conn->query($delete_query)) {
        header("Location: index.php?page=orders");
        exit();
    } else {
        $message = "Ошибка при удалении заказа: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $action == 'add' ? 'Добавление' : 'Редактирование'; ?> заказа - ООО "Обувь"</title>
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
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea {
            height: 80px;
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
        .products-hint {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">ООО "Обувь" - <?php echo $action == 'add' ? 'Добавление' : 'Редактирование'; ?> заказа</div>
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
        <h1><?php echo $action == 'add' ? 'Добавление нового заказа' : 'Редактирование заказа'; ?></h1>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, 'Ошибка') !== false ? 'error' : ''; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <div class="form-row">
                <div class="form-group">
                    <label for="order_number">Номер заказа:</label>
                    <input type="text" id="order_number" name="order_number" 
                           value="<?php echo htmlspecialchars($order['order_number']); ?>" required
                           <?php echo $action == 'edit' ? 'readonly' : ''; ?>>
                </div>
                
                <div class="form-group">
                    <label for="receive_code">Код для получения:</label>
                    <input type="text" id="receive_code" name="receive_code" 
                           value="<?php echo htmlspecialchars($order['receive_code']); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="article_numbers">Состав заказа (артикулы и количество):</label>
                <textarea id="article_numbers" name="article_numbers" required><?php echo htmlspecialchars($order['article_numbers']); ?></textarea>
                <div class="products-hint">
                  <br>
                    Доступные артикулы: 
                    <?php 
                    $article_list = [];
                    foreach ($products as $product) {
                        $article_list[] = $product['article_number'];
                    }
                    echo implode(', ', $article_list);
                    ?>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="order_date">Дата заказа:</label>
                    <input type="date" id="order_date" name="order_date" 
                           value="<?php echo htmlspecialchars($order['order_date']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="delivery_date">Дата доставки:</label>
                    <input type="date" id="delivery_date" name="delivery_date" 
                           value="<?php echo htmlspecialchars($order['delivery_date']); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="pickup_point_id">Пункт выдачи:</label>
                    <select id="pickup_point_id" name="pickup_point_id" required>
                        <option value="">Выберите пункт выдачи</option>
                        <?php foreach ($pickup_points as $point): ?>
                            <option value="<?php echo $point['id']; ?>" 
                                <?php echo ($order['pickup_point_id'] == $point['id']) ? 'selected' : ''; ?>>
                                <?php echo $point['id']; ?> - <?php echo htmlspecialchars($point['address']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="status">Статус заказа:</label>
                    <select id="status" name="status" required>
                        <option value="Новый" <?php echo ($order['status'] == 'Новый') ? 'selected' : ''; ?>>Новый</option>
                        <option value="Завершен" <?php echo ($order['status'] == 'Завершен') ? 'selected' : ''; ?>>Завершен</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="customer_name">ФИО клиента:</label>
                <input type="text" id="customer_name" name="customer_name" 
                       value="<?php echo htmlspecialchars($order['customer_name']); ?>" required>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn">Сохранить</button>
                <a href="index.php?page=orders" class="btn">Отмена</a>
                
                <?php if ($action == 'edit'): ?>
                    <a href="index.php?page=order_edit&action=edit&id=<?php echo $order_id; ?>&delete=1" 
                       class="btn btn-danger" 
                       onclick="return confirm('Вы уверены, что хотите удалить этот заказ?')">
                       Удалить заказ
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</body>
</html>