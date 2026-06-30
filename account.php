<?php
require_once __DIR__ . '/functions.php';
require_login();

$user = current_user();

// Загружаем данные родителя
$parent = null;
$children = [];
$contracts = [];
$payments = [];
$attendance = [];
$schedule = [];

if ($user['role'] === 'parent') {
    // Профиль родителя
    $st = $pdo->prepare("SELECT * FROM parents WHERE user_id = :u");
    $st->execute([':u' => $user['user_id']]);
    $parent = $st->fetch();

    if ($parent) {
        // Дети
        $st = $pdo->prepare("
            SELECT c.*, g.group_name, ag.group_name AS age_group_name
            FROM children c
            JOIN groups g       ON c.group_code = g.group_code
            JOIN age_groups ag  ON g.age_group_id = ag.group_id
            WHERE c.parent_id = :p AND c.is_active = 1
            ORDER BY c.first_name
        ");
        $st->execute([':p' => $parent['parent_id']]);
        $children = $st->fetchAll();

        // Договоры
        $st = $pdo->prepare("
            SELECT con.*, c.first_name AS child_fn, c.last_name AS child_ln, g.group_name
            FROM contracts con
            JOIN children c ON con.child_id = c.child_id
            JOIN groups g   ON con.group_code = g.group_code
            WHERE con.parent_id = :p
            ORDER BY con.start_date DESC
        ");
        $st->execute([':p' => $parent['parent_id']]);
        $contracts = $st->fetchAll();

        // Платежи
        $st = $pdo->prepare("
            SELECT * FROM payments
            WHERE parent_id = :p
            ORDER BY payment_date DESC
            LIMIT 10
        ");
        $st->execute([':p' => $parent['parent_id']]);
        $payments = $st->fetchAll();

        // Посещаемость ребёнка (последние 7 записей по всем детям родителя)
        $st = $pdo->prepare("
            SELECT a.*, c.first_name, c.last_name
            FROM attendance a
            JOIN children c ON a.child_id = c.child_id
            WHERE c.parent_id = :p
            ORDER BY a.attendance_date DESC
            LIMIT 10
        ");
        $st->execute([':p' => $parent['parent_id']]);
        $attendance = $st->fetchAll();

        // Расписание группы первого ребёнка
        if (count($children) > 0) {
            $st = $pdo->prepare("
                SELECT * FROM daily_schedule
                WHERE group_code = :g
                ORDER BY day_of_week, start_time
            ");
            $st->execute([':g' => $children[0]['group_code']]);
            $schedule = $st->fetchAll();
        }
    }
}

$initials = '';
if ($parent) {
    $initials = mb_substr($parent['first_name'], 0, 1) . mb_substr($parent['last_name'], 0, 1);
} else {
    $initials = mb_substr($user['name'] ?: $user['login'], 0, 2);
}
$initials = mb_strtoupper($initials);

// Сгруппируем расписание по дням
$days_map = [1=>'Понедельник',2=>'Вторник',3=>'Среда',4=>'Четверг',5=>'Пятница'];
$schedule_by_day = [];
foreach ($schedule as $row) {
    $schedule_by_day[$row['day_of_week']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет — Сказочный Лес</title>
    <link rel="stylesheet" href="Styles.css">
</head>
<body>

    <header class="header">
        <div class="container header-inner">
            <a href="Index.html" class="logo">
                <div class="logo-img"><img src="img/Logo.png" alt=""></div>
                <div class="logo-text">
                    <div class="logo-name">Сказочный<br>Лес</div>
                </div>
            </a>
            <nav class="nav">
                <a href="Programs.html">Программы</a>
                <a href="Schedule.html">Расписание</a>
                <a href="Teachers.html">Педагоги</a>
                <a href="News.html">Новости</a>
                <a href="Gallery.html">Галерея</a>
                <a href="About.html">О саде</a>
                <a href="Contacts.html">Контакты</a>
            </nav>
            <div class="header-actions">
                <a href="Signup.html" class="btn btn-primary">Записаться</a>
                <div class="lk-avatar" style="width:40px;height:40px;font-size:13px;"><?= e($initials) ?></div>
            </div>
        </div>
    </header>

    <section class="page-hero">
        <div class="container">
            <h1>Личный кабинет родителя</h1>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="lk-layout">
                <!-- Боковая панель -->
                <aside class="lk-sidebar">
                    <div class="lk-user">
                        <div class="lk-avatar"><?= e($initials) ?></div>
                        <div class="lk-user-name"><?= e($user['name'] ?: $user['login']) ?></div>
                        <div class="lk-user-email"><?= e($user['login']) ?></div>
                    </div>

                    <ul class="lk-nav">
                        <li><a href="#children" class="active">👶 Мои дети</a></li>
                        <li><a href="#contracts">📋 Договоры</a></li>
                        <li><a href="#payments">💳 Платежи</a></li>
                        <li><a href="#attendance">📅 Посещаемость</a></li>
                        <li><a href="#schedule">📆 Расписание</a></li>
                    </ul>

                    <a href="auth/logout.php" class="lk-logout">Выйти из аккаунта</a>

                    <?php if ($parent): ?>
                    <div class="lk-child-info">
                        Телефон: <?= e($parent['phone']) ?><br>
                        <?php if ($parent['address']): ?>
                        Адрес: <?= e($parent['address']) ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </aside>

                <!-- Контент -->
                <div class="lk-main">
                    <!-- Дети -->
                    <div id="children" class="lk-card">
                        <div class="lk-card-header">
                            <h2>Мои дети</h2>
                        </div>
                        <?php if ($children): ?>
                        <table class="lk-table">
                            <thead>
                                <tr>
                                    <th>Имя</th>
                                    <th>Дата рождения</th>
                                    <th>Группа</th>
                                    <th>Возрастная категория</th>
                                    <th>Зачислен</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($children as $c): ?>
                                <tr>
                                    <td><?= e($c['first_name'] . ' ' . $c['last_name']) ?></td>
                                    <td><?= e($c['birth_date']) ?></td>
                                    <td><?= e($c['group_name']) ?></td>
                                    <td><?= e($c['age_group_name']) ?></td>
                                    <td><?= e($c['enrollment_date']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p style="color: var(--color-text-muted); font-size: 14px;">Детей в системе пока нет. Свяжитесь с администрацией для добавления.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Договоры -->
                    <div id="contracts" class="lk-card">
                        <div class="lk-card-header">
                            <h2>Договоры</h2>
                        </div>
                        <?php if ($contracts): ?>
                        <table class="lk-table">
                            <thead>
                                <tr>
                                    <th>№</th>
                                    <th>Ребёнок</th>
                                    <th>Группа</th>
                                    <th>Период</th>
                                    <th>Оплата / мес</th>
                                    <th>Статус</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($contracts as $con): ?>
                                <tr>
                                    <td>#<?= e($con['contract_id']) ?></td>
                                    <td><?= e($con['child_fn'] . ' ' . $con['child_ln']) ?></td>
                                    <td><?= e($con['group_name']) ?></td>
                                    <td><?= e($con['start_date']) ?> — <?= e($con['end_date'] ?: '—') ?></td>
                                    <td><?= number_format($con['monthly_fee'], 0, '.', ' ') ?> ₽</td>
                                    <td>
                                        <span class="badge <?= $con['contract_status'] === 'active' ? 'badge-done' : 'badge-pending' ?>">
                                            <?= e($con['contract_status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p style="color: var(--color-text-muted); font-size: 14px;">Договоров нет.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Платежи -->
                    <div id="payments" class="lk-card">
                        <div class="lk-card-header">
                            <h2>Платежи</h2>
                        </div>
                        <?php if ($payments): ?>
                        <table class="lk-table">
                            <thead>
                                <tr>
                                    <th>Дата</th>
                                    <th>Сумма</th>
                                    <th>Способ</th>
                                    <th>Статус</th>
                                    <th>Примечание</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><?= e($p['payment_date']) ?></td>
                                    <td><?= number_format($p['amount'], 0, '.', ' ') ?> ₽</td>
                                    <td><?= e($p['payment_method']) ?></td>
                                    <td>
                                        <span class="badge <?= $p['payment_status'] === 'completed' ? 'badge-done' : 'badge-pending' ?>">
                                            <?= e($p['payment_status']) ?>
                                        </span>
                                    </td>
                                    <td><?= e($p['notes']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p style="color: var(--color-text-muted); font-size: 14px;">Платежей нет.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Посещаемость -->
                    <div id="attendance" class="lk-card">
                        <div class="lk-card-header">
                            <h2>Посещаемость</h2>
                        </div>
                        <?php if ($attendance): ?>
                        <table class="lk-table">
                            <thead>
                                <tr>
                                    <th>Дата</th>
                                    <th>Ребёнок</th>
                                    <th>Был в саду</th>
                                    <th>Заметки</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance as $a): ?>
                                <tr>
                                    <td><?= e($a['attendance_date']) ?></td>
                                    <td><?= e($a['first_name'] . ' ' . $a['last_name']) ?></td>
                                    <td>
                                        <span class="badge <?= $a['is_present'] ? 'badge-done' : 'badge-pending' ?>">
                                            <?= $a['is_present'] ? 'Да' : 'Отсутствовал' ?>
                                        </span>
                                    </td>
                                    <td><?= e($a['notes']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p style="color: var(--color-text-muted); font-size: 14px;">Данных о посещаемости нет.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Расписание -->
                    <?php if ($schedule_by_day): ?>
                    <div id="schedule" class="lk-card">
                        <div class="lk-card-header">
                            <h2>Расписание группы</h2>
                        </div>
                        <p class="card-subtitle">Группа: <?= e($children[0]['group_name']) ?></p>
                        <div class="lk-week-grid">
                            <?php foreach ($days_map as $dnum => $dname): ?>
                                <?php if (!empty($schedule_by_day[$dnum])): ?>
                                <div class="lk-day">
                                    <div class="lk-day-name"><?= e($dname) ?></div>
                                    <ul class="lk-day-list">
                                        <?php foreach ($schedule_by_day[$dnum] as $s): ?>
                                            <li><?= substr($s['start_time'], 0, 5) ?> — <?= e($s['activity_name']) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <div class="footer-logo"><img src="img/white_logo.png" alt=""></div>
                    <div>
                        <div class="logo-name">Сказочный Лес</div>
                        <div class="logo-sub">Частный детский сад</div>
                    </div>
                </div>
                <div>
                    <h4>Разделы</h4>
                    <ul class="footer-list">
                        <li><a href="Programs.html">Программы и услуги</a></li>
                        <li><a href="Schedule.html">Расписание</a></li>
                        <li><a href="Teachers.html">Педагоги</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Контакты</h4>
                    <ul class="footer-list">
                        <li>г. Москва, ул. Абвгдежзийк, 1</li>
                        <li>+7 (495) 000-00-00</li>
                        <li>info@skazles.ru</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">© 2025 Сказочный Лес. Все права защищены.</div>
        </div>
    </footer>

</body>
</html>
