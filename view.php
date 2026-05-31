<?php

// Подключение БД
require 'db.php';

// Получение соединения
$pdo = connectDB();

// Получаем все анкеты и связанные языки
$stmt = $pdo->query("
    SELECT 
        a.*,
        GROUP_CONCAT(pl.name SEPARATOR ', ') AS languages
    FROM applications a

    LEFT JOIN application_languages al
        ON a.id = al.application_id

    LEFT JOIN programming_languages pl
        ON al.language_id = pl.id

    GROUP BY a.id

    ORDER BY a.id DESC
");

// Получаем результат запроса
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">

    <!-- Заголовок страницы -->
    <title>Сохраненные анкеты</title>

    <!-- Подключение стилей -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

    <!-- Заголовок -->
    <h1>Сохраненные анкеты</h1>

    <table>

        <!-- Шапка таблицы -->
        <tr>
            <th>ID</th>
            <th>ФИО</th>
            <th>Телефон</th>
            <th>Email</th>
            <th>Дата рождения</th>
            <th>Пол</th>
            <th>Биография</th>
            <th>Языки</th>
        </tr>

        <!-- Вывод всех анкет -->
        <?php foreach ($applications as $app): ?>

            <tr>

                <td><?= htmlspecialchars($app['id']) ?></td>

                <td><?= htmlspecialchars($app['full_name']) ?></td>

                <td><?= htmlspecialchars($app['phone']) ?></td>

                <td><?= htmlspecialchars($app['email']) ?></td>

                <td><?= htmlspecialchars($app['birth_date']) ?></td>

                <td>

                    <!-- Преобразование значения пола -->
                    <?= $app['gender'] === 'male'
                        ? 'Мужской'
                        : 'Женский' ?>

                </td>

                <td>

                    <!-- Сохранение переносов строк -->
                    <?= nl2br(htmlspecialchars($app['biography'])) ?>

                </td>

                <td>

                    <!-- Список языков -->
                    <?= htmlspecialchars($app['languages']) ?>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

    <div class="links">

        <!-- Возврат к форме -->
        <a href="index.php">
            Вернуться к форме
        </a>

    </div>

</div>

</body>
</html>

?>