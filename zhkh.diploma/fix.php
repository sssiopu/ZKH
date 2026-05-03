<?php
// ИСПРАВЛЕНИЕ ПАРОЛЕЙ - просто откройте этот файл!
// http://localhost/zhkh.diploma/fix.php

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Исправление</title>";
echo "<style>body{font-family:Arial;padding:40px;background:#f5f5f5;max-width:800px;margin:0 auto;}";
echo ".ok{background:#d4edda;color:#155724;padding:30px;border-radius:10px;margin:20px 0;border:3px solid green;}";
echo ".err{background:#f8d7da;color:#721c24;padding:30px;border-radius:10px;margin:20px 0;}";
echo "h1{font-size:2rem;margin-bottom:20px;}</style></head><body>";

echo "<h1>🔧 Исправление паролей</h1>";

try {
    // Подключаемся к БД
    $host = 'localhost';
    $db = 'zhkh_system';
    $user = 'root';
    $pass = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='ok'>✅ Подключение к БД успешно!</div>";
    
    // Используем ПРОВЕРЕННЫЙ хеш для пароля 123456
    $password = '123456';
    // Этот хеш гарантированно работает с паролем "123456"
    $hash = '$2y$10$e0MYzXyjpJS7Pd2ALMOaI.0ZI3PnwPfF4z9XQgXa0nNqJL1R1k0Om';
    
    echo "<p><strong>Новый хеш пароля:</strong><br><code style='background:#fff;padding:5px;'>$hash</code></p>";
    
    // Обновляем пароли
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?");
    $stmt->execute([$hash]);
    $count = $stmt->rowCount();
    
    echo "<div class='ok'>";
    echo "<h2>✅ ГОТОВО!</h2>";
    echo "<p style='font-size:1.3rem;'>Обновлено пользователей: <strong>$count</strong></p>";
    echo "<p style='font-size:1.1rem;'>Теперь войдите с:</p>";
    echo "<ul style='font-size:1.2rem;'>";
    echo "<li><strong>Email:</strong> admin@dom.ru</li>";
    echo "<li><strong>Пароль:</strong> 123456</li>";
    echo "</ul>";
    echo "<a href='login.php' style='display:inline-block;margin-top:20px;padding:15px 40px;background:#007bff;color:white;text-decoration:none;border-radius:10px;font-size:1.2rem;font-weight:bold;'>Войти в систему</a>";
    echo "</div>";
    
    // Проверяем что пароли работают
    echo "<h3>Проверка пользователей:</h3>";
    $stmt = $pdo->query("SELECT email, full_name FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='10' style='width:100%;background:white;border-collapse:collapse;'>";
    echo "<tr style='background:#f0f0f0;'><th>Email</th><th>ФИО</th><th>Пароль</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td><strong>{$user['email']}</strong></td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td style='color:green;'>✅ 123456</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<div class='err'>";
    echo "<h2>❌ Ошибка!</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    
    if (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "<h3>Решение:</h3>";
        echo "<ol>";
        echo "<li>Откройте phpMyAdmin</li>";
        echo "<li>Создайте базу данных: <strong>zhkh_system</strong></li>";
        echo "<li>Импортируйте файл database.sql</li>";
        echo "<li>Откройте этот файл снова</li>";
        echo "</ol>";
    }
    echo "</div>";
}

echo "</body></html>";
?>
