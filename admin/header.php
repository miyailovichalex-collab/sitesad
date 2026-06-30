<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$tables = db_tables($pdo);
$current = $_GET['t'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель — Сказочный Лес</title>
    <link rel="stylesheet" href="../Styles.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body class="admin-body">

    <header class="admin-header">
        <div class="admin-header-inner">
            <a href="index.php" class="admin-logo">
                <span class="admin-logo-mark"></span>
                <span>Админ-панель «Сказочный Лес»</span>
            </a>
            <div class="admin-user">
                <span>👤 <?= e($_SESSION['name'] ?: $_SESSION['login']) ?></span>
                <a href="../auth/logout.php" class="admin-logout">Выйти</a>
            </div>
        </div>
    </header>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="admin-section-title">Таблицы</div>
            <ul class="admin-menu">
                <li><a href="index.php" class="<?= $current === '' ? 'active' : '' ?>">📊 Главная</a></li>
                <?php foreach ($tables['table'] as $tname): ?>
                    <li><a href="table.php?t=<?= e($tname) ?>" class="<?= $current === $tname ? 'active' : '' ?>">
                        📁 <?= e($tname) ?>
                    </a></li>
                <?php endforeach; ?>
            </ul>

            <div class="admin-section-title">Представления (только просмотр)</div>
            <ul class="admin-menu">
                <?php foreach ($tables['view'] as $vname): ?>
                    <li><a href="view.php?t=<?= e($vname) ?>" class="<?= $current === $vname ? 'active' : '' ?>">
                        👁 <?= e($vname) ?>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <main class="admin-main">
