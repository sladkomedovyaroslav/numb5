<?php

// Запуск сессии
session_start();

// Удаление всех данных сессии
session_destroy();

// Возврат на страницу входа
header('Location: login.php');
exit();

?>