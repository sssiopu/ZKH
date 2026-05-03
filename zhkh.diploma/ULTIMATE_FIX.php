<?php
/**
 * СУПЕР-ПРОСТОЕ ИСПРАВЛЕНИЕ ПАРОЛЕЙ
 * http://localhost/zhkh.diploma/ULTIMATE_FIX.php
 */

$host = 'localhost';
$dbname = 'zhkh_system';
$username = 'root';
$password_db = '';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Исправление паролей</title>";
echo "<style>body{font-family:Arial;padding:40px;background:#f0f0f0;max-width:800px;margin:0 auto;}";
echo ".ok{background:#28a745;color:white;padding:30px;border-radius:15px;margin:20px 0;font-size:1.2rem;}";
echo ".err{background:#dc3545;color:white;padding:30px;border-radius:15px;margin:20px 0;}";
echo ".info{background:#17a2b8;color:white;padding:20px;border-radius:10px;margin:20px 0;}";
echo "h1{color:#333;text-align:center;font-size:2.5rem;}";
echo ".btn{display:inline-block;padding:20px 40px;background:#007bff;color:white;text-decoration:none;border-radius:10px;font-size:1.3rem;font-weight:bold;margin:10px;}";
echo "pre{background:#2d2d2d;color:#f8f8f8;padding:20px;border-radius:10px;overflow-x:auto;}</style></head><body>";

echo "<h1>🔧 Исправление паролей</h1>";

try {
    // Подключаемся к БД
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='info'>✅ Подключились к базе данных: $dbname</div>";
    
    // Генерируем 3 разных хеша для каждого пользователя
    $password = '123456';
    
    $hash1 = password_hash($password, PASSWORD_DEFAULT);
    $hash2 = password_hash($password, PASSWORD_DEFAULT);
    $hash3 = password_hash($password, PASSWORD_DEFAULT);
    
    echo "<div class='info'>";
    echo "<h2>Генерируем новые хеши для пароля: <strong>$password</strong></h2>";
    echo "<p>Хеш 1: <code>$hash1</code></p>";
    echo "<p>Хеш 2: <code>$hash2</code></p>";
    echo "<p>Хеш 3: <code>$hash3</code></p>";
    echo "</div>";
    
    // Проверяем что хеши работают
    $test1 = password_verify($password, $hash1);
    $test2 = password_verify($password, $hash2);
    $test3 = password_verify($password, $hash3);
    
    if (!$test1 || !$test2 || !$test3) {
        echo "<div class='err'>❌ ОШИБКА: Сгенерированные хеши не работают!</div>";
        exit;
    }
    
    echo "<div class='ok'>✅ Все хеши проверены - работают!</div>";
    
    // Обновляем каждого пользователя отдельно
    echo "<h2>Обновляем пользователей:</h2>";
    
    // Admin
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = 'admin@dom.ru'");
    $stmt->execute([$hash1]);
    echo "<div class='ok'>✅ admin@dom.ru - обновлён (хеш 1)</div>";
    
    // Resident
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = 'resident@dom.ru'");
    $stmt->execute([$hash3]);
    echo "<div class='ok'>✅ resident@dom.ru - обновлён (хеш 3)</div>";
    
    // Проверяем результат
    echo "<h2>Проверка результата:</h2>";
    
    $stmt = $pdo->query("SELECT email, password_hash FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $all_ok = true;
    foreach ($users as $user) {
        $works = password_verify($password, $user['password_hash']);
        
        if ($works) {
            echo "<div class='ok'>✅ {$user['email']} - пароль РАБОТАЕТ!</div>";
        } else {
            echo "<div class='err'>❌ {$user['email']} - пароль НЕ работает!</div>";
            $all_ok = false;
        }
    }
    
    if ($all_ok) {
        echo "<div class='ok' style='font-size:1.5rem;text-align:center;padding:40px;'>";
        echo "<h1 style='color:white;'>🎉 ВСЁ ГОТОВО!</h1>";
        echo "<p>Все пароли успешно обновлены!</p>";
        echo "<p style='font-size:1.8rem;margin:30px 0;'><strong>Пароль для всех: $password</strong></p>";
        echo "<a href='login.php' class='btn' style='background:#28a745;font-size:1.5rem;'>🔓 ВОЙТИ В СИСТЕМУ</a>";
        echo "</div>";
        
        echo "<div class='info'>";
        echo "<h3>Данные для входа:</h3>";
        echo "<table border='1' cellpadding='15' style='width:100%;background:white;color:#333;'>";
        echo "<tr><th>Email</th><th>Пароль</th><th>Роль</th></tr>";
        echo "<tr><td><strong>admin@dom.ru</strong></td><td>$password</td><td>Администратор</td></tr>";
        echo "<tr><td><strong>resident@dom.ru</strong></td><td>$password</td><td>Жилец</td></tr>";
        echo "</table>";
        echo "</div>";
    } else {
        echo "<div class='err'>";
        echo "<h2>⚠️ Что-то пошло не так!</h2>";
        echo "<p>Обратитесь за помощью</p>";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<div class='err'>";
    echo "<h2>❌ Ошибка базы данных!</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "</body></html>";
?>
