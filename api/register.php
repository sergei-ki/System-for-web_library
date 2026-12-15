<?php
require_once __DIR__ . '/../config/library_db.php';

$errors = [];
$old = [
    'login' => '',
    'name' => '',
    'surname' => '',
    'patronymic' => '',
    'phone' => '',
    'email' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login      = trim($_POST['login'] ?? '');
    $password   = $_POST['password'] ?? '';
    $password2  = $_POST['password2'] ?? '';
    $name       = trim($_POST['name'] ?? '');
    $surname    = trim($_POST['surname'] ?? '');
    $patronymic = trim($_POST['patronymic'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $email      = trim($_POST['email'] ?? '');

    $old = compact('login', 'name', 'surname', 'patronymic', 'phone', 'email');

    // Валидация данных
    // логин
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $login)) {
        $errors[] = "Логин: только латиница, цифры и _ (3–30 символов)";
    }
    // пароль
    if (strlen($password) < 6) {
        $errors[] = "Пароль не менее 6 символов";
    }
    if ($password !== $password2) {
        $errors[] = "Пароли не совпадают";
    }
    if (preg_match('/\s/', $password)) {
        $errors[] = "Пароль не должен содержать пробелы";
    }

    // телефон
    $phone_clean = preg_replace('/\D/', '', $phone);
    if (strlen($phone_clean) < 10 || strlen($phone_clean) > 15) {
        $errors[] = "Введите корректный номер телефона";
    } else {
        $phone = '+' . $phone_clean;
    }
    // почта
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Некорректный email";
    }
    // уникальность
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id, login FROM users WHERE login = ?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) $errors[] = "Логин уже занят";

        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = "На эту почту уже зарегистрирован аккаунт";
    }

    // регистрация
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO users 
              (login, password, name, surname, patronymic, phone, email, role_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)
        ");
        try {
            $stmt->execute([
                $login,
                $hash,
                $surname,
                $name,
                $patronymic,
                $phone,
                $email
            ]);
            header("Location: login.php?registered=1");
            echo 123;
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = "Логин или email уже заняты";
            } else {
                $errors[] = "Техническая ошибка";
            }
        }
    }
}
