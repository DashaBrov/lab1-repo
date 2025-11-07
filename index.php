<?php
session_start();

// Подключение к базе данных
$host = "MySQL-8.0";
$db   = 'shoe_store';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Функция проверки авторизации
function checkAuth() {
    if (!isset($_SESSION['user_id']) && $_SESSION['user_role'] !== 'guest') {
        header("Location: index.php");
        exit();
    }
}

// Функция проверки администратора
function checkAdmin() {
    if ($_SESSION['user_role'] != 'admin') {
        header("Location: index.php?page=products");
        exit();
    }
}

// Обработка выхода
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Обработка входа гостя
if (isset($_GET['guest'])) {
    $_SESSION['user_role'] = 'guest';
    $_SESSION['user_full_name'] = 'Гость';
    header("Location: index.php?page=products");
    exit();
}

// Определяем текущую страницу
$page = 'login';
if (isset($_GET['page'])) {
    $page = $_GET['page'];
}

// Маршрутизация
switch ($page) {
    case 'login':
        include 'pages/login.php';
        break;
    case 'products':
        if (!isset($_SESSION['user_role'])) {
            header("Location: index.php");
            exit();
        }
        include 'pages/products.php';
        break;
    case 'orders':
        checkAuth();
        include 'pages/orders.php';
        break;
    case 'product_edit':
        checkAuth();
        checkAdmin();
        include 'pages/product_edit.php';
        break;
    case 'order_edit':
        checkAuth();
        checkAdmin();
        include 'pages/order_edit.php';
        break;
    default:
        include 'pages/login.php';
}
?>