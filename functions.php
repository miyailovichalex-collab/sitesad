<?php
/**
 * Общие функции: валидация, безопасность, доступ
 */

require_once __DIR__ . '/config.php';

/* ---------- Безопасный вывод ---------- */
function e($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

/* ---------- Авторизация / доступ ---------- */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function current_user() {
    if (!is_logged_in()) return null;
    return [
        'user_id' => $_SESSION['user_id'],
        'login'   => $_SESSION['login'] ?? '',
        'role'    => $_SESSION['role']  ?? 'parent',
        'name'    => $_SESSION['name']  ?? '',
    ];
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: /Login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        die('Доступ запрещён. Только для администраторов.');
    }
}

/* ---------- Валидация ---------- */
function v_required($v) {
    return isset($v) && trim((string)$v) !== '';
}

function v_email($v) {
    return filter_var($v, FILTER_VALIDATE_EMAIL) !== false;
}

function v_phone($v) {
    // Принимаем форматы: +7-900-123-4567, +7 (900) 123-45-67, 89001234567 и т.п.
    $digits = preg_replace('/\D/', '', $v);
    return strlen($digits) >= 10 && strlen($digits) <= 15;
}

function v_min_length($v, $min) {
    return mb_strlen((string)$v) >= $min;
}

function normalize_phone($v) {
    // Приводим к виду +7-XXX-XXX-XXXX
    $d = preg_replace('/\D/', '', $v);
    if (strlen($d) === 11 && ($d[0] === '7' || $d[0] === '8')) {
        $d = '7' . substr($d, 1);
        return '+' . substr($d, 0, 1) . '-' . substr($d, 1, 3) . '-' . substr($d, 4, 3) . '-' . substr($d, 7, 4);
    }
    return $v;
}

/* ---------- Flash-сообщения ---------- */
function flash_set($key, $value) {
    $_SESSION['flash'][$key] = $value;
}

function flash_get($key) {
    $v = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $v;
}

/* ---------- Работа с БД (вспомогательные) ---------- */
function db_tables(PDO $pdo) {
    $sql = "SELECT TABLE_NAME, TABLE_TYPE
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = :s
            ORDER BY TABLE_TYPE, TABLE_NAME";
    $st = $pdo->prepare($sql);
    $st->execute([':s' => DB_NAME]);
    $tables = ['table' => [], 'view' => []];
    foreach ($st->fetchAll() as $r) {
        if ($r['TABLE_TYPE'] === 'BASE TABLE') $tables['table'][] = $r['TABLE_NAME'];
        else $tables['view'][] = $r['TABLE_NAME'];
    }
    return $tables;
}

function db_columns(PDO $pdo, $table) {
    $sql = "SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY, COLUMN_DEFAULT, EXTRA, COLUMN_TYPE
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = :s AND TABLE_NAME = :t
            ORDER BY ORDINAL_POSITION";
    $st = $pdo->prepare($sql);
    $st->execute([':s' => DB_NAME, ':t' => $table]);
    return $st->fetchAll();
}

function db_pk(PDO $pdo, $table) {
    foreach (db_columns($pdo, $table) as $c) {
        if ($c['COLUMN_KEY'] === 'PRI') return $c['COLUMN_NAME'];
    }
    // Если PK нет (бывает в дампах), пробуем первую колонку
    $cols = db_columns($pdo, $table);
    return $cols[0]['COLUMN_NAME'] ?? null;
}

function is_view(PDO $pdo, $name) {
    $st = $pdo->prepare("SELECT TABLE_TYPE FROM information_schema.TABLES
                         WHERE TABLE_SCHEMA = :s AND TABLE_NAME = :t");
    $st->execute([':s' => DB_NAME, ':t' => $name]);
    $r = $st->fetch();
    return $r && $r['TABLE_TYPE'] === 'VIEW';
}

/* ---------- Безопасные имена таблиц/полей ---------- */
function safe_name($name) {
    return preg_replace('/[^a-zA-Z0-9_]/', '', $name);
}
