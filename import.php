<?php
$import_message = "";

if ($_POST && isset($_FILES['import_file'])) {
    $file_type = $_POST['file_type'];
    $file = $_FILES['import_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_path = $file['tmp_name'];
        
        // Простой парсинг CSV (Excel файлы будем обрабатывать как CSV)
        if (($handle = fopen($file_path, "r")) !== FALSE) {
            $header = fgetcsv($handle, 1000, ",");
            $imported_count = 0;
            
            switch ($file_type) {
                case 'users':
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if (count($data) >= 4) {
                            $login = $conn->real_escape_string($data[0]);
                            $password = $conn->real_escape_string($data[1]);
                            $full_name = $conn->real_escape_string($data[2]);
                            $role = $conn->real_escape_string($data[3]);
                            
                            $query = "INSERT INTO users (login, password, full_name, role) 
                                     VALUES ('$login', '$password', '$full_name', '$role') 
                                     ON DUPLICATE KEY UPDATE 
                                     password='$password', full_name='$full_name', role='$role'";
                            
                            if ($conn->query($query)) {
                                $imported_count++;
                            }
                        }
                    }
                    break;
                    
                case 'pickup_points':
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if (count($data) >= 3) {
                            $address = $conn->real_escape_string($data[0]);
                            $phone = $conn->real_escape_string($data[1]);
                            $work_hours = $conn->real_escape_string($data[2]);
                            
                            $query = "INSERT INTO pickup_points (address, phone, work_hours) 
                                     VALUES ('$address', '$phone', '$work_hours') 
                                     ON DUPLICATE KEY UPDATE 
                                     phone='$phone', work_hours='$work_hours'";
                            
                            if ($conn->query($query)) {
                                $imported_count++;
                            }
                        }
                    }
                    break;
                    
                case 'orders':
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if (count($data) >= 6) {
                            $article_number = $conn->real_escape_string($data[0]);
                            $status = $conn->real_escape_string($data[1]);
                            $delivery_address = $conn->real_escape_string($data[2]);
                            $order_date = $conn->real_escape_string($data[3]);
                            $customer_name = $conn->real_escape_string($data[4]);
                            $customer_phone = $conn->real_escape_string($data[5]);
                            
                            $query = "INSERT INTO orders (article_number, status, delivery_address, order_date, customer_name, customer_phone) 
                                     VALUES ('$article_number', '$status', '$delivery_address', '$order_date', '$customer_name', '$customer_phone') 
                                     ON DUPLICATE KEY UPDATE 
                                     status='$status', delivery_address='$delivery_address', customer_name='$customer_name', customer_phone='$customer_phone'";
                            
                            if ($conn->query($query)) {
                                $imported_count++;
                            }
                        }
                    }
                    break;
                    
                case 'products':
                    // Сначала получим ID для связей
                    $categories = [];
                    $cat_result = $conn->query("SELECT id, name FROM categories");
                    while ($row = $cat_result->fetch_assoc()) {
                        $categories[$row['name']] = $row['id'];
                    }
                    
                    $manufacturers = [];
                    $man_result = $conn->query("SELECT id, name FROM manufacturers");
                    while ($row = $man_result->fetch_assoc()) {
                        $manufacturers[$row['name']] = $row['id'];
                    }
                    
                    $suppliers = [];
                    $sup_result = $conn->query("SELECT id, name FROM suppliers");
                    while ($row = $sup_result->fetch_assoc()) {
                        $suppliers[$row['name']] = $row['id'];
                    }
                    
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if (count($data) >= 9) {
                            $name = $conn->real_escape_string($data[0]);
                            $description = $conn->real_escape_string($data[1]);
                            $category_name = $conn->real_escape_string($data[2]);
                            $manufacturer_name = $conn->real_escape_string($data[3]);
                            $supplier_name = $conn->real_escape_string($data[4]);
                            $price = floatval($data[5]);
                            $stock_quantity = intval($data[6]);
                            $discount = floatval($data[7]);
                            $image_index = intval($data[8]);
                            
                            $category_id = $categories[$category_name] ?? 1;
                            $manufacturer_id = $manufacturers[$manufacturer_name] ?? 1;
                            $supplier_id = $suppliers[$supplier_name] ?? 1;
                            
                            $image_path = "resources/images/" . $image_index . ".jpg";
                            
                            $query = "INSERT INTO products (name, description, category_id, manufacturer_id, supplier_id, price, stock_quantity, discount, image_path) 
                                     VALUES ('$name', '$description', $category_id, $manufacturer_id, $supplier_id, $price, $stock_quantity, $discount, '$image_path') 
                                     ON DUPLICATE KEY UPDATE 
                                     description='$description', category_id=$category_id, manufacturer_id=$manufacturer_id, supplier_id=$supplier_id, price=$price, stock_quantity=$stock_quantity, discount=$discount";
                            
                            if ($conn->query($query)) {
                                $imported_count++;
                            }
                        }
                    }
                    break;
            }
            
            fclose($handle);
            $import_message = "Успешно импортировано записей: $imported_count";
        }
    } else {
        $import_message = "Ошибка загрузки файла";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Импорт данных - ООО "Обувь"</title>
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
        .container {
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        .import-form {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        select, input[type="file"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .btn {
            background-color: #00FA9A;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            color: #000;
            display: inline-block;
        }
        .btn:hover {
            background-color: #2E8B57;
            color: #fff;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .file-info {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">ООО "Обувь" - Импорт данных</div>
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
        <h1>Импорт данных из Excel файлов</h1>
        
        <?php if (!empty($import_message)): ?>
            <div class="message success"><?php echo $import_message; ?></div>
        <?php endif; ?>
        
        <div class="import-form">
            <form method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Тип данных для импорта:</label>
                    <select name="file_type" required>
                        <option value="">Выберите тип данных</option>
                        <option value="users">Пользователи (user_import.xlsx)</option>
                        <option value="pickup_points">Пункты выдачи (Пункты выдачи_import.xlsx)</option>
                        <option value="orders">Заказы (Заказ_import.xlsx)</option>
                        <option value="products">Товары (другие данные)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Файл для импорта (CSV/Excel):</label>
                    <input type="file" name="import_file" accept=".csv,.xlsx,.xls" required>
                </div>
                
                <button type="submit" class="btn">Импортировать данные</button>
            </form>
        </div>
        
        <div class="file-info">
            <h3>Инструкция по импорту:</h3>
            <p><strong>Формат файлов должен быть CSV (можно сохранить Excel как CSV):</strong></p>
            <ul>
                <li><strong>Пользователи:</strong> логин, пароль, ФИО, роль</li>
                <li><strong>Пункты выдачи:</strong> адрес, телефон, часы работы</li>
                <li><strong>Заказы:</strong> артикул, статус, адрес доставки, дата заказа, имя клиента, телефон</li>
                <li><strong>Товары:</strong> название, описание, категория, производитель, поставщик, цена, количество, скидка, номер картинки</li>
            </ul>
            <p>Перед импортом убедитесь, что файлы находятся в папке resources/</p>
        </div>
        
        <div style="margin-top: 30px;">
            <h3>Быстрый импорт тестовых данных:</h3>
            <a href="index.php?page=import_auto" class="btn">Импортировать все тестовые данные</a>
        </div>
    </div>
</body>
</html>