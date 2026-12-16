<?php
require_once __DIR__ . '/../config/library_db.php';

session_start();

$message = '';
$message_type = '';

if (isset($_SESSION['user_id'])) {
    header("Location: /index.php");
    exit;
}

if (isset($_GET['registered'])) {
    $message = "Регистрация прошла успешно! Войдите в систему.";
    $message_type = 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    // проверка
    if (empty($login)) {
        $message = "Введите логин";
        $message_type = 'error';
    } elseif (empty($password)) {
        $message = "Введите пароль";
        $message_type = 'error';
    } else {
        // поиск пользователя
        $stmt = $pdo->prepare("
            SELECT id, login, password, surname, name, patronymic, role_id 
            FROM users 
            WHERE login = ?
        ");
        $stmt->execute([$login]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']      = $user['id'];
            $_SESSION['user_login']   = $user['login'];
            $_SESSION['user_fio']     = $user['surname'] . ' ' . $user['name'] . ' ' . $user['patronymic'];
            $_SESSION['role_id']      = $user['role_id'];

            header("Location: /index.php");
            exit;
        } else {
            $message = "Неверный логин или пароль";
            $message_type = 'error';
        }
    }
}
?>