<?php
require_once __DIR__ . '/../functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /Login.php');
    exit;
}

$login    = trim($_POST['email'] ?? $_POST['login'] ?? '');
$password = $_POST['password'] ?? '';

$errors = [];
if (!v_required($login))    $errors[] = 'Укажите email или логин';
if (!v_required($password)) $errors[] = 'Укажите пароль';

if ($errors) {
    flash_set('login_errors', $errors);
    flash_set('login_data', ['email' => $login]);
    header('Location: /Login.php');
    exit;
}

// Ищем пользователя
$st = $pdo->prepare("SELECT user_id, login, password, role, is_active FROM users WHERE login = :l LIMIT 1");
$st->execute([':l' => $login]);
$user = $st->fetch();

// В дампе есть пользователи с пар. 'hashed_password_N' — поддержим оба варианта
// (хеш через password_verify, а если хеш не валидный — сравним напрямую)
$ok = false;
if ($user) {
    if (password_verify($password, $user['password'])) {
        $ok = true;
    } elseif ($user['password'] === $password) {
        // Дамповые пароли — для удобства разработки
        $ok = true;
    }
}

if (!$ok || !$user || !$user['is_active']) {
    flash_set('login_errors', ['Неверный email или пароль']);
    flash_set('login_data', ['email' => $login]);
    header('Location: /Login.php');
    exit;
}

// Подтягиваем имя
$name = '';
if ($user['role'] === 'parent') {
    $p = $pdo->prepare("SELECT first_name, last_name FROM parents WHERE user_id = :u");
    $p->execute([':u' => $user['user_id']]);
    $r = $p->fetch();
    if ($r) $name = $r['first_name'] . ' ' . $r['last_name'];
} elseif ($user['role'] === 'staff') {
    $p = $pdo->prepare("SELECT first_name, last_name FROM staff WHERE user_id = :u");
    $p->execute([':u' => $user['user_id']]);
    $r = $p->fetch();
    if ($r) $name = $r['first_name'] . ' ' . $r['last_name'];
} else {
    $name = $user['login'];
}

$_SESSION['user_id'] = (int)$user['user_id'];
$_SESSION['login']   = $user['login'];
$_SESSION['role']    = $user['role'];
$_SESSION['name']    = $name;

if ($user['role'] === 'admin') {
    header('Location: /admin/index.php');
} else {
    header('Location: /account.php');
}
exit;
