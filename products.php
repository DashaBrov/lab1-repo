<?php
// Получение параметров фильтрации и поиска
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$supplier_filter = isset($_GET['supplier']) ? intval($_GET['supplier']) : 0;
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$sort = isset($_GET['sort']) ? $conn->real_escape_string($_GET['sort']) : 'name_asc';

// Базовый запрос для товаров
$query = "SELECT p.*, c.name as category_name, m.name as manufacturer_name, s.name as supplier_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          LEFT JOIN manufacturers m ON p.manufacturer_id = m.id 
          LEFT JOIN suppliers s ON p.supplier_id = s.id 
          WHERE 1=1";

// Поиск (только для менеджера и администратора)
if (!empty($search) && ($_SESSION['user_role'] == 'manager' || $_SESSION['user_role'] == 'admin')) {
    $query .= " AND (p.name LIKE '%$search%' OR p.description LIKE '%$search%' OR p.article_number LIKE '%$search%')";
}

// Фильтр по поставщику (только для менеджера и администратора)
if ($supplier_filter > 0 && ($_SESSION['user_role'] == 'manager' || $_SESSION['user_role'] == 'admin')) {
    $query .= " AND p.supplier_id = $supplier_filter";
}

// Фильтр по категории (только для менеджера и администратора)
if ($category_filter > 0 && ($_SESSION['user_role'] == 'manager' || $_SESSION['user_role'] == 'admin')) {
    $query .= " AND p.category_id = $category_filter";
}

// Сортировка (только для менеджера и администратора)
if ($_SESSION['user_role'] == 'manager' || $_SESSION['user_role'] == 'admin') {
    switch ($sort) {
        case 'stock_asc':
            $query .= " ORDER BY p.stock_quantity ASC";
            break;
        case 'stock_desc':
            $query .= " ORDER BY p.stock_quantity DESC";
            break;
        case 'price_asc':
            $query .= " ORDER BY p.price ASC";
            break;
        case 'price_desc':
            $query .= " ORDER BY p.price DESC";
            break;
        default:
            $query .= " ORDER BY p.name ASC";
    }
} else {
    // Для гостя и клиента - только базовая сортировка
    $query .= " ORDER BY p.name ASC";
}

$products_result = $conn->query($query);
$products = [];
if ($products_result) {
    while ($row = $products_result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Получение списков для фильтров
$suppliers = [];
$categories = [];
if ($_SESSION['user_role'] == 'manager' || $_SESSION['user_role'] == 'admin') {
    $suppliers_result = $conn->query("SELECT id, name FROM suppliers ORDER BY name");
    while ($row = $suppliers_result->fetch_assoc()) {
        $suppliers[] = $row;
    }
    
    $categories_result = $conn->query("SELECT id, name FROM categories ORDER BY name");
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Товары - ООО "Обувь"</title>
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
        
        .filters {
            background-color: #f8f9fa;
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
        }
        .filter-group {
            margin-bottom: 15px;
            display: inline-block;
            margin-right: 20px;
        }
        .filter-group label {
            display: block;
            margin-bottom: 5px;
        }
        .filter-group input,
        .filter-group select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 200px;
        }
        
        .products-container {
            padding: 20px;
        }
        .product-item {
            border: 1px solid #ddd;
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 5px;
            display: flex;
        }
        .product-image {
            width: 150px;
            height: 150px;
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            border: 1px solid #dee2e6;
        }
        .product-image img {
            max-width: 100%;
            max-height: 100%;
        }
        .product-info {
            flex: 1;
        }
        .product-header {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .product-details {
            margin-bottom: 10px;
        }
        .price {
            font-size: 16px;
        }
        .original-price {
            text-decoration: line-through;
            color: red;
        }
        .discount-price {
            color: black;
            font-weight: bold;
        }
        
        .high-discount {
            background-color: #2e8b5696 !important;
            color: white;
        }
        .out-of-stock {
            background-color: #87CEEB !important;
        }
        .article-number {
            font-weight: bold;
            color: #2E8B57;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">ООО "Обувь" - Система управления</div>
        <div class="user-info">
            <div>Пользователь: <?php echo htmlspecialchars($_SESSION['user_full_name']); ?></div>
            <div class="nav-buttons">
                <?php if ($_SESSION['user_role'] == 'manager' || $_SESSION['user_role'] == 'admin'): ?>
                    <a href="index.php?page=orders" class="btn">Заказы</a>
                <?php endif; ?>
                <?php if ($_SESSION['user_role'] == 'admin'): ?>
                    <a href="index.php?page=product_edit&action=add" class="btn">Добавить товар</a>
                <?php endif; ?>
                <a href="index.php?logout=1" class="btn">Выйти</a>
            </div>
        </div>
    </div>

    <?php if ($_SESSION['user_role'] == 'manager' || $_SESSION['user_role'] == 'admin'): ?>
    <div class="filters">
        <form method="get" id="filterForm">
            <input type="hidden" name="page" value="products">
            
            <div class="filter-group">
                <label>Поиск:</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Поиск по артикулу, названию...">
            </div>
            
            <div class="filter-group">
                <label>Фильтр по поставщику:</label>
                <select name="supplier">
                    <option value="0">Все поставщики</option>
                    <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?php echo $supplier['id']; ?>" 
                            <?php echo ($supplier_filter == $supplier['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($supplier['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label>Фильтр по категории:</label>
                <select name="category">
                    <option value="0">Все категории</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                            <?php echo ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label>Сортировка:</label>
                <select name="sort">
                    <option value="name_asc" <?php echo ($sort == 'name_asc') ? 'selected' : ''; ?>>По названию</option>
                    <option value="price_asc" <?php echo ($sort == 'price_asc') ? 'selected' : ''; ?>>Цена ↑</option>
                    <option value="price_desc" <?php echo ($sort == 'price_desc') ? 'selected' : ''; ?>>Цена ↓</option>
                    <option value="stock_asc" <?php echo ($sort == 'stock_asc') ? 'selected' : ''; ?>>Количество ↑</option>
                    <option value="stock_desc" <?php echo ($sort == 'stock_desc') ? 'selected' : ''; ?>>Количество ↓</option>
                </select>
            </div>
            
            <div class="filter-group">
                <button type="submit" class="btn" style="margin-top: 20px;">Применить</button>
                <a href="index.php?page=products" class="btn" style="margin-top: 20px;">Сбросить</a>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="products-container">
        <?php if (empty($products)): ?>
            <div style="text-align: center; padding: 40px;">
                <h3>Товары не найдены</h3>
            </div>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <?php
                $css_class = '';
                if ($product['stock_quantity'] == 0) {
                    $css_class = 'out-of-stock';
                } elseif ($product['discount'] > 15) {
                    $css_class = 'high-discount';
                }
                
                $final_price = $product['price'] * (1 - $product['discount'] / 100);
                $has_discount = $product['discount'] > 0;
                ?>
                
                <div class="product-item <?php echo $css_class; ?>" 
                     <?php if ($_SESSION['user_role'] == 'admin'): ?>
                     onclick="location.href='index.php?page=product_edit&action=edit&id=<?php echo $product['id']; ?>'" 
                     style="cursor: pointer;"
                     <?php endif; ?>>
                    
<div class="product-image">
    <?php 
    $image_filename = $product['image_path'];
    
    if (!empty($image_filename)): 
        $image_path = "resourses/images/" . $image_filename;
    ?>
        <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
    <?php else: ?>
        <img src="resourses/picture.png" alt="Нет изображения">
    <?php endif; ?>
</div>
                    
                    <div class="product-info">
                        <div class="product-header">
                            <span class="article-number"><?php echo htmlspecialchars($product['article_number']); ?></span> | 
                            <?php echo htmlspecialchars($product['category_name']); ?> | <?php echo htmlspecialchars($product['name']); ?>
                        </div>
                        
                        <div class="product-details">
                            <div><strong>Описание товара:</strong> <?php echo htmlspecialchars($product['description']); ?></div>
                            <div><strong>Производитель:</strong> <?php echo htmlspecialchars($product['manufacturer_name']); ?></div>
                            <div><strong>Поставщик:</strong> <?php echo htmlspecialchars($product['supplier_name']); ?></div>
                            <div class="price">
                                <strong>Цена:</strong> 
                                <?php if ($has_discount): ?>
                                    <span class="original-price"><?php echo number_format($product['price'], 2, '.', ' '); ?> руб.</span>
                                    <span class="discount-price"><?php echo number_format($final_price, 2, '.', ' '); ?> руб.</span>
                                <?php else: ?>
                                    <?php echo number_format($product['price'], 2, '.', ' '); ?> руб.
                                <?php endif; ?>
                            </div>
                            <div><strong>Единица измерения:</strong> <?php echo htmlspecialchars($product['unit']); ?></div>
                            <div><strong>Количество на складе:</strong> <?php echo $product['stock_quantity']; ?></div>
                        </div>
                        
                        <div><strong>Действующая скидка:</strong> <?php echo $product['discount']; ?>%</div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        // Автоматическая отправка формы при изменении
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('input[name="search"], select[name="supplier"], select[name="category"], select[name="sort"]');
            inputs.forEach(input => {
                input.addEventListener('change', function() {
                    document.getElementById('filterForm').submit();
                });
            });
            
            // Для поиска в реальном времени с задержкой
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                let timeout;
                searchInput.addEventListener('input', function() {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => {
                        document.getElementById('filterForm').submit();
                    }, 500);
                });
            }
        });
    </script>
</body>
</html>