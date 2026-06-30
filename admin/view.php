<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$name = safe_name($_GET['t'] ?? '');
if (!$name) { header('Location: index.php'); exit; }

$tables = db_tables($pdo);
if (!in_array($name, $tables['view'], true)) {
    if (in_array($name, $tables['table'], true)) {
        header('Location: table.php?t=' . urlencode($name));
        exit;
    }
    die('Представление не найдено');
}

$columns = db_columns($pdo, $name);
$rows = $pdo->query("SELECT * FROM `$name` LIMIT 500")->fetchAll();

require __DIR__ . '/header.php';
?>

<h1 class="admin-h1">👁 Представление <code><?= e($name) ?></code></h1>
<p class="admin-lead">Только для просмотра. Представления — результат SQL-запроса; данные нельзя изменить здесь.</p>

<div class="admin-toolbar">
    <span class="admin-toolbar-info">Строк: <?= count($rows) ?> (показано до 500)</span>
</div>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <?php foreach ($columns as $c): ?>
                    <th><?= e($c['COLUMN_NAME']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="<?= count($columns) ?>" class="admin-empty">Строк нет</td></tr>
            <?php else: foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($columns as $c):
                        $v = $row[$c['COLUMN_NAME']] ?? '';
                    ?>
                        <td><?= e($v) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/footer.php'; ?>
