<?php require __DIR__ . '/header.php'; ?>

<h1 class="admin-h1">Главная админ-панели</h1>
<p class="admin-lead">База данных <code>private_kindergarten</code>. Слева — все таблицы и представления.</p>

<div class="admin-stats">
    <?php
    $stats = [];
    foreach ($tables['table'] as $t) {
        $cnt = $pdo->query("SELECT COUNT(*) FROM `" . safe_name($t) . "`")->fetchColumn();
        $stats[$t] = $cnt;
    }
    foreach ($stats as $tname => $cnt): ?>
    <a class="admin-stat-card" href="table.php?t=<?= e($tname) ?>">
        <div class="admin-stat-name"><?= e($tname) ?></div>
        <div class="admin-stat-num"><?= (int)$cnt ?></div>
        <div class="admin-stat-label">записей</div>
    </a>
    <?php endforeach; ?>
</div>

<h2 class="admin-h2">Представления (Views)</h2>
<div class="admin-views-list">
    <?php foreach ($tables['view'] as $v):
        $cnt = $pdo->query("SELECT COUNT(*) FROM `" . safe_name($v) . "`")->fetchColumn();
    ?>
    <a class="admin-view-link" href="view.php?t=<?= e($v) ?>">
        <span>👁 <?= e($v) ?></span>
        <span class="admin-view-cnt"><?= (int)$cnt ?> строк</span>
    </a>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/footer.php'; ?>
