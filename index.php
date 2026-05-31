<?php

// Запуск сессии
session_start();

// Подключение БД
require 'db.php';

// Получение соединения
$pdo = connectDB();

// Получаем список языков программирования
$stmt = $pdo->query("SELECT * FROM programming_languages ORDER BY name");
$languages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Проверяем авторизацию
$isAuth = !empty($_SESSION['user_id']);

$currentUser = null;

// Если пользователь авторизован
if ($isAuth) {

    // Загружаем его анкету
    $stmt = $pdo->prepare("
        SELECT * FROM applications
        WHERE id = ?
    ");

    $stmt->execute([$_SESSION['user_id']]);

    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Обработка GET-запроса
if ($_SERVER['REQUEST_METHOD'] == 'GET') {

    $messages = [];

    $generatedCredentials = '';

    // Показываем логин и пароль после регистрации
    if (!empty($_COOKIE['generated_login']) &&
        !empty($_COOKIE['generated_password'])) {

        $generatedCredentials =
            'Ваш логин: ' .
            $_COOKIE['generated_login'] .
            ' | Пароль: ' .
            $_COOKIE['generated_password'];

        // Удаляем после первого показа
        setcookie('generated_login', '', time() - 3600);
        setcookie('generated_password', '', time() - 3600);
    }

    // Сообщение об успешном сохранении
    if (!empty($_COOKIE['save'])) {

        setcookie('save', '', time() - 3600);

        $messages[] = 'Данные успешно сохранены.';
    }

    // Подставляем данные пользователя в форму
    if ($isAuth && $currentUser) {

        $_COOKIE['full_name_value'] = $currentUser['full_name'];
        $_COOKIE['phone_value'] = $currentUser['phone'];
        $_COOKIE['email_value'] = $currentUser['email'];
        $_COOKIE['birth_date_value'] = $currentUser['birth_date'];
        $_COOKIE['gender_value'] = $currentUser['gender'];
        $_COOKIE['biography_value'] = $currentUser['biography'];
    }

    // Проверяем наличие ошибок в cookies
    $errors = [
        'full_name' => !empty($_COOKIE['full_name_error']),
        'phone' => !empty($_COOKIE['phone_error']),
        'email' => !empty($_COOKIE['email_error']),
        'birth_date' => !empty($_COOKIE['birth_date_error']),
        'gender' => !empty($_COOKIE['gender_error']),
        'languages' => !empty($_COOKIE['languages_error']),
        'agreement' => !empty($_COOKIE['agreement_error'])
    ];

    $error_messages = [];

    // Загружаем тексты ошибок
    foreach ($errors as $field => $value) {

        if ($value) {

            $error_messages[$field] = $_COOKIE[$field . '_error'];

            // Удаляем ошибку после показа
            setcookie($field . '_error', '', time() - 3600);
        }
    }

    // Отображаем форму
    include 'form.php';
    exit();
}

// Получаем данные формы
$full_name = trim($_POST['full_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$birth_date = trim($_POST['birth_date'] ?? '');
$gender = $_POST['gender'] ?? '';
$biography = trim($_POST['biography'] ?? '');
$agreement = isset($_POST['agreement']);
$selected_languages = $_POST['languages'] ?? [];

$hasErrors = false;

// Проверка ФИО
if (empty($full_name) || !preg_match('/^[а-яА-Яa-zA-Z\s\-]+$/u', $full_name)) {

    setcookie(
        'full_name_error',
        'Допустимы только буквы, пробелы и дефис.',
        0
    );

    $hasErrors = true;
}

// Проверка телефона
if (empty($phone) || !preg_match('/^[\d\s\-\+\(\)]+$/', $phone)) {

    setcookie(
        'phone_error',
        'Допустимы цифры, пробелы и символы + - ( )',
        0
    );

    $hasErrors = true;
}

// Проверка email
if (empty($email) || !preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $email)) {

    setcookie(
        'email_error',
        'Введите корректный email.',
        0
    );

    $hasErrors = true;
}

// Проверка даты рождения
if (empty($birth_date)) {

    setcookie(
        'birth_date_error',
        'Укажите дату рождения.',
        0
    );

    $hasErrors = true;
}

// Проверка пола
if (!in_array($gender, ['male', 'female'])) {

    setcookie(
        'gender_error',
        'Выберите пол.',
        0
    );

    $hasErrors = true;
}

// Проверка языков программирования
if (empty($selected_languages)) {

    setcookie(
        'languages_error',
        'Выберите хотя бы один язык.',
        0
    );

    $hasErrors = true;
}

// Проверка согласия
if (!$agreement) {

    setcookie(
        'agreement_error',
        'Необходимо согласие.',
        0
    );

    $hasErrors = true;
}

// Сохраняем введённые значения в cookies
setcookie('full_name_value', $full_name, time() + 60 * 60 * 24 * 365);
setcookie('phone_value', $phone, time() + 60 * 60 * 24 * 365);
setcookie('email_value', $email, time() + 60 * 60 * 24 * 365);
setcookie('birth_date_value', $birth_date, time() + 60 * 60 * 24 * 365);
setcookie('gender_value', $gender, time() + 60 * 60 * 24 * 365);
setcookie('biography_value', $biography, time() + 60 * 60 * 24 * 365);

// Если есть ошибки — возвращаем на форму
if ($hasErrors) {

    header('Location: index.php');
    exit();
}

try {

    // Начало транзакции
    $pdo->beginTransaction();

    // Режим редактирования
    if ($isAuth) {

        // Обновляем анкету
        $stmt = $pdo->prepare("
            UPDATE applications
            SET
                full_name = ?,
                phone = ?,
                email = ?,
                birth_date = ?,
                gender = ?,
                biography = ?,
                agreement = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $full_name,
            $phone,
            $email,
            $birth_date,
            $gender,
            $biography,
            $agreement ? 1 : 0,
            $_SESSION['user_id']
        ]);

        $application_id = $_SESSION['user_id'];

        // Удаляем старые языки
        $stmt = $pdo->prepare("
            DELETE FROM application_languages
            WHERE application_id = ?
        ");

        $stmt->execute([$application_id]);

    } else {

        // Генерация логина
        $generatedLogin = 'user_' . time();

        // Генерация пароля
        $generatedPassword = bin2hex(random_bytes(4));

        // Хеширование пароля
        $passwordHash = password_hash(
            $generatedPassword,
            PASSWORD_DEFAULT
        );

        // Создание новой анкеты
        $stmt = $pdo->prepare("
            INSERT INTO applications
            (
                full_name,
                phone,
                email,
                birth_date,
                gender,
                biography,
                agreement,
                login,
                password_hash
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $full_name,
            $phone,
            $email,
            $birth_date,
            $gender,
            $biography,
            $agreement ? 1 : 0,
            $generatedLogin,
            $passwordHash
        ]);

        // Получаем ID новой записи
        $application_id = $pdo->lastInsertId();

        // Сохраняем логин для показа
        setcookie(
            'generated_login',
            $generatedLogin,
            time() + 60
        );

        // Сохраняем пароль для показа
        setcookie(
            'generated_password',
            $generatedPassword,
            time() + 60
        );
    }

    // Подготовка записи языков
    $stmt = $pdo->prepare("
        INSERT INTO application_languages
        (application_id, language_id)
        VALUES (?, ?)
    ");

    // Сохраняем выбранные языки
    foreach ($selected_languages as $language_id) {

        $stmt->execute([
            $application_id,
            $language_id
        ]);
    }

    // Подтверждаем транзакцию
    $pdo->commit();

} catch (Exception $e) {

    die('Ошибка: ' . $e->getMessage());
}

// Флаг успешного сохранения
setcookie('save', '1');

// Возвращаемся на форму
header('Location: index.php');
exit();

?>