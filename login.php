<?php
$login_err = "";

if ($_POST && isset($_POST['login']) && isset($_POST['password'])) {
    $login = $conn->real_escape_string($_POST['login']);
    $password = $conn->real_escape_string($_POST['password']);
    
    $query = "SELECT id, login, password, full_name, role FROM users WHERE login = '$login' AND password = '$password' LIMIT 1";
    $result = $conn->query($query);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_login'] = $row['login'];
        $_SESSION['user_full_name'] = $row['full_name'];
        $_SESSION['user_role'] = $row['role'];
        
        header("Location: index.php?page=products");
        exit();
    } else {
        $login_err = "Неверный логин или пароль.";
    }
}

if (isset($_GET['guest'])) {
    $_SESSION['user_role'] = 'guest';
    $_SESSION['user_full_name'] = 'Гость';
    header("Location: index.php?page=products");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в систему - ООО "Обувь"</title>
    <style>
        body {
            font-family: 'Times New Roman', serif;
            background-color: #7FFF00;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .login-container {
            background-color: #FFFFFF;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            width: 400px;
            text-align: center;
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo img {
            max-width: 80px;
            margin-bottom: 15px;
        }
        .logo h1 {
            color: #2E8B57;
            margin: 0 0 5px 0;
            font-size: 24px;
        }
        .logo p {
            color: #666;
            margin: 0;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
            font-family: 'Times New Roman', serif;
        }
        .btn {
            background-color: #00FA9A;
            color: #000;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
            margin-bottom: 10px;
            text-decoration: none;
            display: block;
            box-sizing: border-box;
            font-family: 'Times New Roman', serif;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
        .btn:hover {
            background-color: #2E8B57;
            color: #fff;
        }
        .btn-guest {
            background-color: #7FFF00;
        }
        .btn-guest:hover {
            background-color: #2E8B57;
            color: #fff;
        }
        .error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #ffe6e6;
            border: 1px solid #ffcccc;
            border-radius: 5px;
        }
        .test-data {
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 5px;
            font-size: 14px;
            text-align: left;
            border: 1px solid #e9ecef;
        }
        .test-data strong {
            color: #2E8B57;
            display: block;
            margin-bottom: 8px;
        }
        .form-divider {
            margin: 20px 0;
            border: none;
            border-top: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <!-- Замените logo.png на ваш файл логотипа -->
            <img src="resourses/icon.png" alt="ООО Обувь" onerror="this.style.display='none'">
            <h1>ООО "Обувь"</h1>
            <p>Система управления продажами</p>
        </div>
        
        <?php if (!empty($login_err)): ?>
            <div class="error"><?php echo $login_err; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <div class="form-group">
                <label for="login">Логин:</label>
                <input type="text" id="login" name="login" required placeholder="Введите ваш логин">
            </div>
            <div class="form-group">
                <label for="password">Пароль:</label>
                <input type="password" id="password" name="password" required placeholder="Введите ваш пароль">
            </div>
            <button type="submit" class="btn">Войти в систему</button>
        </form>
        
        <hr class="form-divider">
        
        <a href="index.php?guest=1" class="btn btn-guest">Войти как гость</a>
        
    </div>

    <script>
        // Простая валидация формы
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.querySelector('form');
            const loginInput = document.getElementById('login');
            const passwordInput = document.getElementById('password');
            
            loginForm.addEventListener('submit', function(e) {
                if (loginInput.value.trim() === '') {
                    alert('Пожалуйста, введите логин');
                    e.preventDefault();
                    return false;
                }
                if (passwordInput.value.trim() === '') {
                    alert('Пожалуйста, введите пароль');
                    e.preventDefault();
                    return false;
                }
            });
            
            // Автозаполнение для тестирования
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('test')) {
                const testUser = urlParams.get('test');
                if (testUser === 'admin') {
                    loginInput.value = '94d5ous@gmail.com';
                    passwordInput.value = 'uzWC67';
                } else if (testUser === 'manager') {
                    loginInput.value = 'ldiph5e@tutanota.com';
                    passwordInput.value = '8ntwUp';
                } else if (testUser === 'client') {
                    loginInput.value = '5d4zbu@tutanota.com';
                    passwordInput.value = 'rwVDh9';
                }
            }
        });
    </script>
</body>
</html>