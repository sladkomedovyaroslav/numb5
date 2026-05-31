<?php

// Запуск сессии
session_start();

// Подключение БД
require 'db.php';

// Получение соединения
$pdo = connectDB();

$error = '';

// Обработка формы входа
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Получаем логин и пароль
    $login = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Ищем пользователя по логину
    $stmt = $pdo->prepare("
        SELECT * FROM applications
        WHERE login = ?
    ");

    $stmt->execute([$login]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Проверяем пароль
    if ($user && password_verify($password, $user['password_hash'])) {

        // Запоминаем пользователя в сессии
        $_SESSION['user_id'] = $user['id'];

        // Переход на форму
        header('Location: index.php');
        exit();

    } else {

        // Ошибка авторизации
        $error = 'Неверный логин или пароль.';
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">

    <!-- Заголовок страницы -->
    <title>Вход</title>

    <!-- Подключение стилей -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

    <!-- Заголовок -->
    <h1>Вход</h1>

    <!-- Вывод ошибки -->
    <?php if ($error): ?>

        <div class="error-message">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <!-- Форма авторизации -->
    <form method="POST">

        <label>Логин</label>

        <input type="text" name="login">

        <label>Пароль</label>

        <input type="password" name="password">

        <button type="submit">
            Войти
        </button>

    </form>

</div>

</body>
</html>