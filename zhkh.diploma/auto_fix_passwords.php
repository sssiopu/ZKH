<?php
/**
 * АВТОМАТИЧЕСКОЕ ИСПРАВЛЕНИЕ ПАРОЛЕЙ
 * Просто откройте этот файл в браузере!
 * http://localhost/zhkh.diploma/auto_fix_passwords.php
 */

echo "<!DOCTYPE html>
<html lang='ru'>
<head>
    <meta charset='UTF-8'>
    <title>Автоматическое исправление паролей</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; max-width: 900px; margin: 0 auto; }
        .success { background: #d4edda; color: #155724; padding: 20px; border-radius: 10px; margin: 20px 0; border: 3px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; padding: 20px; border-radius: 10px; margin: 20px 0; border: 3px solid #dc3545; }
        .info { background: #d1ecf1; color: #0c5460; padding: 20px; border-radius: 10px; margin: 20px 0; }
        h1 { color: #333; font-size: 2rem; }
        h2 { color: #666; margin-top: 30px; }
        pre { background: #fff; padding: 15px; border: 1px solid #ddd; overflow-x: auto; border-radius: 5px; }
        .btn { display: inline-block; padding: 15px 30px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; font-weight: bold; }
        .btn:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background: #f0f0f0; font-weight: bold; }
    </style>
</head>
<body>";

echo "<h1>🔧 Автоматическое исправление паролей</h1>";

// Подключаемся к БД
try {
    require_once 'includes/config.php';
    $db = db();
    echo "<div class='success'>✅ Подключение к базе данных успешно!</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Ошибка подключения к БД: " . $e->getMessage() . "</div>";
    echo "<p>Проверьте файл includes/config.php</p>";
    exit;
}

// Генерируем правильный хеш для пароля 123456
$password = '123456';
$correct_hash = password_hash($password, PASSWORD_DEFAULT);

echo "<div class='info'>";
echo "<h2>📋 Информация:</h2>";
echo "<p><strong>Пароль:</strong> $password</p>";
echo "<p><strong>Новый хеш:</strong></p>";
echo "<pre>$correct_hash</pre>";
echo "</div>";

// Проверяем текущих пользователей
echo "<h2>👥 Пользователи ДО исправления:</h2>";

try {
    $stmt = $db->query("SELECT user_id, email, full_name, password_hash FROM users");
    $users_before = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users_before)) {
        echo "<div class='error'>❌ В таблице users нет пользователей! Импортируйте database.sql заново.</div>";
        exit;
    }
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Email</th><th>ФИО</th><th>Пароль работает?</th></tr>";
    
    foreach ($users_before as $user) {
        $works = password_verify($password, $user['password_hash']);
        echo "<tr>";
        echo "<td>{$user['user_id']}</td>";
        echo "<td><strong>{$user['email']}</strong></td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td style='color: " . ($works ? 'green' : 'red') . ";'>" . ($works ? '✅ Да' : '❌ Нет') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<div class='error'>❌ Ошибка: " . $e->getMessage() . "</div>";
    exit;
}

// ИСПРАВЛЯЕМ ПАРОЛИ!
echo "<h2>🔨 Исправление паролей...</h2>";

try {
    $db->beginTransaction();
    
    // Обновляем пароли для всех пользователей
    $stmt = $db->prepare("UPDATE users SET password_hash = ?");
    $stmt->execute([$correct_hash]);
    $updated = $stmt->rowCount();
    
    $db->commit();
    
    echo "<div class='success'>";
    echo "<h3>✅ УСПЕШНО ИСПРАВЛЕНО!</h3>";
    echo "<p>Обновлено пользователей: <strong>$updated</strong></p>";
    echo "</div>";
    
} catch (PDOException $e) {
    $db->rollBack();
    echo "<div class='error'>❌ Ошибка при обновлении: " . $e->getMessage() . "</div>";
    exit;
}

// Проверяем результат
echo "<h2>👥 Пользователи ПОСЛЕ исправления:</h2>";

try {
    $stmt = $db->query("SELECT user_id, email, full_name, password_hash FROM users");
    $users_after = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Email</th><th>ФИО</th><th>Пароль работает?</th></tr>";
    
    $all_ok = true;
    foreach ($users_after as $user) {
        $works = password_verify($password, $user['password_hash']);
        if (!$works) $all_ok = false;
        
        echo "<tr style='background: " . ($works ? '#d4edda' : '#f8d7da') . ";'>";
        echo "<td>{$user['user_id']}</td>";
        echo "<td><strong>{$user['email']}</strong></td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td style='color: " . ($works ? 'green' : 'red') . "; font-weight: bold;'>" . ($works ? '✅ РАБОТАЕТ!' : '❌ НЕ работает') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if ($all_ok) {
        echo "<div class='success'>";
        echo "<h2>🎉 ВСЁ ГОТОВО!</h2>";
        echo "<p style='font-size: 1.2rem;'>Теперь вы можете войти в систему!</p>";
        echo "<h3>Данные для входа:</h3>";
        echo "<ul style='font-size: 1.1rem;'>";
        echo "<li><strong>Email:</strong> admin@dom.ru (или любой другой)</li>";
        echo "<li><strong>Пароль:</strong> 123456</li>";
        echo "</ul>";
        echo "<a href='login.php' class='btn' style='font-size: 1.2rem;'>🔓 ОТКРЫТЬ СТРАНИЦУ ВХОДА</a>";
        echo "</div>";
    } else {
        echo "<div class='error'>";
        echo "<h3>⚠️ Что-то пошло не так!</h3>";
        echo "<p>Попробуйте выполнить скрипт заново или обратитесь за помощью.</p>";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<div class='error'>❌ Ошибка: " . $e->getMessage() . "</div>";
}

echo "<hr style='margin: 40px 0;'>";
echo "<div class='info'>";
echo "<h3>📝 Что было сделано:</h3>";
echo "<ol>";
echo "<li>Сгенерирован правильный PHP хеш для пароля '123456'</li>";
echo "<li>Обновлены пароли всех пользователей в БД</li>";
echo "<li>Проверена работоспособность паролей</li>";
echo "</ol>";
echo "<p><strong>Теперь вы можете войти!</strong></p>";
echo "</div>";

echo "</body></html>";
?>
