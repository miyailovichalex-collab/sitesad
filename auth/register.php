<?php
require_once __DIR__ . '/../functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /Register.php');
    exit;
}

// Получаем поля
$first_name = trim($_POST['first_name'] ?? '');
$last_name  = trim($_POST['last_name']  ?? '');
$email      = trim($_POST['email']      ?? '');
$phone      = trim($_POST['phone']      ?? '');
$password   = $_POST['password'] ?? '';
$consent    = isset($_POST['consent']);

$errors = [];

// Серверная валидация (даже если JS обошли)
if (!v_required($first_name)) $errors[] = 'Укажите имя';
if (!v_required($last_name))  $errors[] = 'Укажите фамилию';
if (!v_required($email))      $errors[] = 'Укажите email';
elseif (!v_email($email))     $errors[] = 'Некорректный email';
if (!v_required($phone))      $errors[] = 'Укажите телефон';
elseif (!v_phone($phone))     $errors[] = 'Некорректный телефон';
if (!v_required($password))   $errors[] = 'Укажите пароль';
elseif (!v_min_length($password, 8)) $errors[] = 'Пароль должен быть не короче 8 символов';
if (!$consent)                $errors[] = 'Необходимо согласие на обработку данных';

if ($errors) {
    flash_set('register_errors', $errors);
    flash_set('register_data', $_POST);
    header('Location: /Register.php');
    exit;
}

// Проверим что такого логина (= email) ещё нет
$login = $email;
$check = $pdo->prepare("SELECT user_id FROM users WHERE login = :l");
$check->execute([':l' => $login]);
if ($check->fetch()) {
    flash_set('register_errors', ['Пользователь с таким email уже зарегистрирован']);
    flash_set('register_data', $_POST);
    header('Location: /Register.php');
    exit;
}

// Создаём пользователя + запись parents в одной транзакции
try {
    $pdo->beginTransaction();

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins  = $pdo->prepare(
        "INSERT INTO users (login, password, role, created_date, is_active)
         VALUES (:l, :p, 'parent', CURDATE(), 1)"
    );
    $ins->execute([':l' => $login, ':p' => $hash]);
    $user_id = (int)$pdo->lastInsertId();

    $insP = $pdo->prepare(
        "INSERT INTO parents (user_id, first_name, last_name, phone, email, has_debt)
         VALUES (:u, :fn, :ln, :ph, :em, 0)"
    );
    $insP->execute([
        ':u'  => $user_id,
        ':fn' => $first_name,
        ':ln' => $last_name,
        ':ph' => normalize_phone($phone),
        ':em' => $email,
    ]);

    $pdo->commit();

    // Сразу авторизуем
    $_SESSION['user_id'] = $user_id;
    $_SESSION['login']   = $login;
    $_SESSION['role']    = 'parent';
    $_SESSION['name']    = $first_name . ' ' . $last_name;

    header('Location: /account.php');
    exit;
} catch (Throwable $e) {
    $pdo->rollBack();
    flash_set('register_errors', ['Ошибка регистрации: ' . $e->getMessage()]);
    header('Location: /Register.php');
    exit;
}
