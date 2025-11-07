<?php
// Проверяем, что пользователь имеет доступ к заказам
if ($_SESSION['user_role'] != 'manager' && $_SESSION['user_role'] != 'admin') {
    header("Location: index.php?page=products");
    exit();
}

// Получение заказов с информацией о пунктах выдачи
$query = "SELECT o.*, pp.address as pickup_address 
          FROM orders o 
          LEFT JOIN pickup_points pp ON o.pickup_point_id = pp.id 
          ORDER BY o.order_date DESC";
$orders_result = $conn->query($query);
$orders = [];
if ($orders_result) {
    while ($row = $orders_result->fetch_assoc()) {
        $orders[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заказы - ООО "Обувь"</title>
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
        
        .orders-container {
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .order-item {
            border: 1px solid #ddd;
            margin-bottom: 20px;
            padding: 20px;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        .order-header {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #2E8B57;
            border-bottom: 2px solid #7FFF00;
            padding-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .order-number {
            font-size: 20px;
        }
        .order-status {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 14px;
            font-weight: bold;
        }
        .status-Новый {
            background-color: #007bff;
            color: white;
        }
        .status-Завершен {
            background-color: #28a745;
            color: white;
        }
        .order-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .order-field {
            margin-bottom: 8px;
        }
        .order-field strong {
            display: inline-block;
            width: 150px;
        }
        .articles-list {
            grid-column: 1 / -1;
            background-color: #e9ecef;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">ООО "Обувь" - Управление заказами</div>
        <div class="user-info">
            <div>Пользователь: <?php echo htmlspecialchars($_SESSION['user_full_name']); ?></div>
            <div class="nav-buttons">
                <a href="index.php?page=products" class="btn">Товары</a>
                <?php if ($_SESSION['user_role'] == 'admin'): ?>
                    <a href="index.php?page=order_edit&action=add" class="btn">Добавить заказ</a>
                <?php endif; ?>
                <a href="index.php?logout=1" class="btn">Выйти</a>
            </div>
        </div>
    </div>

    <div class="orders-container">
        <h1>Список заказов</h1>
        
        <?php if (empty($orders)): ?>
            <div style="text-align: center; padding: 40px;">
                <h3>Заказы не найдены</h3>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-item" 
                     <?php if ($_SESSION['user_role'] == 'admin'): ?>
                     onclick="location.href='index.php?page=order_edit&action=edit&id=<?php echo $order['id']; ?>'" 
                     style="cursor: pointer;"
                     <?php endif; ?>>
                    
                    <div class="order-header">
                        <div class="order-number">
                            Заказ №<?php echo htmlspecialchars($order['order_number']); ?>
                        </div>
                        <div class="order-status status-<?php echo htmlspecialchars($order['status']); ?>">
                            <?php echo htmlspecialchars($order['status']); ?>
                        </div>
                    </div>
                    
                    <div class="order-details">
                        <div>
                            <div class="order-field">
                                <strong>Артикул заказа:</strong> <?php echo htmlspecialchars($order['order_number']); ?>
                            </div>
                            <div class="order-field">
                                <strong>Код для получения:</strong> <?php echo htmlspecialchars($order['receive_code']); ?>
                            </div>
                            <div class="order-field">
                                <strong>Дата заказа:</strong> <?php echo htmlspecialchars($order['order_date']); ?>
                            </div>
                            <div class="order-field">
                                <strong>Дата доставки:</strong> 
                                <?php echo $order['delivery_date'] ? htmlspecialchars($order['delivery_date']) : 'Не указана'; ?>
                            </div>
                        </div>
                        <div>
                            <div class="order-field">
                                <strong>Клиент:</strong> <?php echo htmlspecialchars($order['customer_name']); ?>
                            </div>
                            <div class="order-field">
                                <strong>Адрес пункта выдачи:</strong> 
                                <?php echo htmlspecialchars($order['pickup_address']); ?>
                            </div>
                            <div class="order-field">
                                <strong>ID пункта выдачи:</strong> <?php echo $order['pickup_point_id']; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="articles-list">
                        <strong>Состав заказа:</strong> <?php echo htmlspecialchars($order['article_numbers']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>