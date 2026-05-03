<?php
/**
 * ПОЛНАЯ ДИАГНОСТИКА СИСТЕМЫ
 * Откройте: http://localhost/zhkh.diploma/debug.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Диагностика</title>";
echo "<style>
body{font-family:Arial;padding:20px;background:#f5f5f5;max-width:1000px;margin:0 auto;}
.ok{background:#d4edda;color:#155724;padding:20px;border-radius:10px;margin:15px 0;}
.err{background:#f8d7da;color:#721c24;padding:20px;border-radius:10px;margin:15px 0;}
.info{background:#d1ecf1;color:#0c5460;padding:20px;border-radius:10px;margin:15px 0;}
h1{color:#333;}h2{color:#666;margin-top:30px;}
pre{background:white;padding:15px;overflow-x:auto;border:1px solid #ddd;}
table{width:100%;border-collapse:collapse;background:white;margin:15px 0;}
th,td{padding:12px;border:1px solid #ddd;text-align:left;}
th{background:#f0f0f0;}
.btn{display:inline-block;padding:15px 30px;background:#007bff;color:white;text-decoration:none;border-radius:5px;margin:10px 5px;font-weight:bold;}
</style></head><body>";

echo "<h1>🔍 Полная диагностика системы ДомУчет</h1>";

// 1. Проверка PHP
echo "<h2>1️⃣ Информация о PHP</h2>";
echo "<div class='info'>";
echo "<strong>Версия PHP:</strong> " . PHP_VERSION . "<br>";
echo "<strong>password_hash доступен:</strong> " . (function_exists('password_hash') ? '✅ Да' : '❌ Нет') . "<br>";
echo "<strong>password_verify доступен:</strong> " . (function_exists('password_verify') ? '✅ Да' : '❌ Нет') . "<br>";
echo "<strong>PDO доступен:</strong> " . (class_exists('PDO') ? '✅ Да' : '❌ Нет') . "<br>";
echo "</div>";

// 2. Тест хеша пароля
echo "<h2>2️⃣ Тест хеширования пароля</h2>";
$test_password = '123456';
$test_hash = '$2y$10$e0MYzXyjpJS7Pd2ALMOaI.0ZI3PnwPfF4z9XQgXa0nNqJL1R1k0Om';

echo "<div class='info'>";
echo "<strong>Тестовый пароль:</strong> $test_password<br>";
echo "<strong>Эталонный хеш:</strong><br><code>$test_hash</code><br><br>";

$verify_result = password_verify($test_password, $test_hash);
if ($verify_result) {
    echo "<div class='ok'>✅ password_verify('$test_password', хеш) = TRUE<br>Хеш РАБОТАЕТ!</div>";
} else {
    echo "<div class='err'>❌ password_verify('$test_password', хеш) = FALSE<br>Хеш НЕ работает!</div>";
}

// Генерируем новый хеш
$new_hash = password_hash($test_password, PASSWORD_DEFAULT);
echo "<strong>Новый сгенерированный хеш:</strong><br><code>$new_hash</code><br>";
$new_verify = password_verify($test_password, $new_hash);
echo "<strong>Проверка нового хеша:</strong> " . ($new_verify ? '✅ Работает' : '❌ Не работает') . "<br>";
echo "</div>";

// 3. Подключение к БД
echo "<h2>3️⃣ Подключение к базе данных</h2>";
try {
    // Пробуем подключиться напрямую
    $host = 'localhost';
    $dbname = 'zhkh_system';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='ok'>✅ Подключение к БД успешно!<br>";
    echo "База: $dbname<br>";
    echo "Хост: $host<br>";
    echo "Пользователь: $username</div>";
    
} catch (PDOException $e) {
    echo "<div class='err'>❌ Ошибка подключения к БД:<br>" . $e->getMessage() . "</div>";
    echo "<div class='info'><h3>Решение:</h3><ol>";
    echo "<li>Убедитесь что MySQL запущен в OpenServer</li>";
    echo "<li>Проверьте что база 'zhkh_system' существует</li>";
    echo "<li>Импортируйте database.sql</li>";
    echo "</ol></div>";
    exit;
}

// 4. Проверка таблицы users
echo "<h2>4️⃣ Проверка таблицы users</h2>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        echo "<div class='err'>❌ В таблице users НЕТ пользователей!<br>Импортируйте database.sql заново</div>";
        exit;
    }
    
    echo "<div class='ok'>✅ Найдено пользователей: $count</div>";
    
} catch (PDOException $e) {
    echo "<div class='err'>❌ Таблица users не найдена!<br>" . $e->getMessage() . "</div>";
    exit;
}

// 5. Проверка данных пользователей
echo "<h2>5️⃣ Данные пользователей и проверка паролей</h2>";
try {
    $stmt = $pdo->query("SELECT user_id, email, full_name, password_hash, is_active FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Email</th><th>ФИО</th><th>Активен</th><th>Хеш (первые 30 символов)</th><th>Пароль работает?</th></tr>";
    
    $password = '123456';
    $all_working = true;
    
    foreach ($users as $user) {
        $works = password_verify($password, $user['password_hash']);
        if (!$works) $all_working = false;
        
        $bg = $works ? '#d4edda' : '#f8d7da';
        $color = $works ? 'green' : 'red';
        
        echo "<tr style='background:$bg;'>";
        echo "<td>{$user['user_id']}</td>";
        echo "<td><strong>{$user['email']}</strong></td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td>" . ($user['is_active'] ? '✅' : '❌') . "</td>";
        echo "<td><code>" . substr($user['password_hash'], 0, 30) . "...</code></td>";
        echo "<td style='color:$color;font-weight:bold;font-size:1.1rem;'>";
        echo $works ? '✅ РАБОТАЕТ' : '❌ НЕ РАБОТАЕТ';
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if ($all_working) {
        echo "<div class='ok'>";
        echo "<h2>🎉 ВСЁ ОТЛИЧНО!</h2>";
        echo "<p style='font-size:1.2rem;'>Все пароли работают! Вы можете войти в систему.</p>";
        echo "<a href='login.php' class='btn' style='font-size:1.2rem;'>🔓 Войти в систему</a>";
        echo "</div>";
    } else {
        echo "<div class='err'>";
        echo "<h3>⚠️ ПРОБЛЕМА: Некоторые пароли НЕ работают!</h3>";
        echo "<p>Нажмите кнопку ниже чтобы исправить:</p>";
        echo "<form method='POST' style='display:inline;'>";
        echo "<button type='submit' name='fix_passwords' class='btn' style='background:#dc3545;border:none;cursor:pointer;'>🔧 ИСПРАВИТЬ ПАРОЛИ СЕЙЧАС</button>";
        echo "</form>";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<div class='err'>❌ Ошибка: " . $e->getMessage() . "</div>";
}

// 6. Исправление паролей если нажата кнопка
if (isset($_POST['fix_passwords'])) {
    echo "<h2>6️⃣ Исправление паролей...</h2>";
    try {
        // Генерируем НОВЫЙ хеш прямо сейчас!
        $password = '123456';
        $correct_hash = password_hash($password, PASSWORD_DEFAULT);
        
        echo "<div class='info'><strong>Генерируем новый хеш:</strong><br><code>$correct_hash</code></div>";
        
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?");
        $stmt->execute([$correct_hash]);
        $updated = $stmt->rowCount();
        
        echo "<div class='ok'>";
        echo "<h3>✅ ПАРОЛИ ИСПРАВЛЕНЫ!</h3>";
        echo "<p>Обновлено пользователей: <strong>$updated</strong></p>";
        echo "<p><strong>Перезагрузите страницу чтобы увидеть результат</strong></p>";
        echo "<a href='debug.php' class='btn'>🔄 Перезагрузить</a>";
        echo "<a href='login.php' class='btn' style='background:#28a745;'>🔓 Войти в систему</a>";
        echo "</div>";
        
    } catch (PDOException $e) {
        echo "<div class='err'>❌ Ошибка при исправлении: " . $e->getMessage() . "</div>";
    }
}

// 7. Тестовая авторизация
echo "<h2>7️⃣ Тест авторизации</h2>";
echo "<div class='info'>";
echo "<h3>Попробуем авторизоваться как admin:</h3>";

try {
    $test_email = 'admin@dom.ru';
    $test_pass = '123456';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$test_email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo "<div class='err'>❌ Пользователь '$test_email' не найден в БД!</div>";
    } else {
        echo "<strong>Пользователь найден:</strong><br>";
        echo "Email: {$user['email']}<br>";
        echo "ФИО: {$user['full_name']}<br>";
        echo "Активен: " . ($user['is_active'] ? 'Да' : 'Нет') . "<br><br>";
        
        $verify = password_verify($test_pass, $user['password_hash']);
        
        if ($verify) {
            echo "<div class='ok' style='font-size:1.1rem;'>";
            echo "<strong>✅ ПАРОЛЬ ПРАВИЛЬНЫЙ!</strong><br>";
            echo "Авторизация должна работать!<br><br>";
            echo "Войдите с:<br>";
            echo "Email: <strong>$test_email</strong><br>";
            echo "Пароль: <strong>$test_pass</strong>";
            echo "</div>";
        } else {
            echo "<div class='err' style='font-size:1.1rem;'>";
            echo "<strong>❌ ПАРОЛЬ НЕПРАВИЛЬНЫЙ!</strong><br>";
            echo "password_verify('$test_pass', хеш) = FALSE<br><br>";
            echo "Текущий хеш в БД:<br><code>{$user['password_hash']}</code><br><br>";
            echo "Нужно исправить! Нажмите кнопку 'ИСПРАВИТЬ ПАРОЛИ' выше.";
            echo "</div>";
        }
    }
} catch (PDOException $e) {
    echo "<div class='err'>❌ Ошибка: " . $e->getMessage() . "</div>";
}
echo "</div>";

echo "<hr style='margin:40px 0;'>";
echo "<div class='info'>";
echo "<h3>📝 Итог:</h3>";
echo "<p>Эта страница показывает ВСЮ информацию о системе.</p>";
echo "<p>Если все пароли показывают ✅ РАБОТАЕТ - можете войти в систему!</p>";
echo "<p>Если показывает ❌ НЕ РАБОТАЕТ - нажмите кнопку исправления.</p>";
echo "</div>";

echo "</body></html>";
?>
