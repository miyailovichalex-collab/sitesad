<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$table = $_GET['t'] ?? '';
$table = safe_name($table);
if (!$table) { header('Location: index.php'); exit; }

// Проверим что это реальная таблица (не view, не чужое)
$tables = db_tables($pdo);
if (!in_array($table, $tables['table'], true)) {
    if (in_array($table, $tables['view'], true)) {
        header('Location: view.php?t=' . urlencode($table));
        exit;
    }
    die('Таблица не найдена');
}

$columns = db_columns($pdo, $table);
$pk      = db_pk($pdo, $table);

/* ---------- Обработка действий ---------- */
$action = $_POST['_action'] ?? '';
$msg = null;
$msg_type = 'ok';

function form_value(array $columns, array $post) {
    $data = [];
    foreach ($columns as $c) {
        $name = $c['COLUMN_NAME'];
        if (!array_key_exists($name, $post)) continue;
        $v = $post[$name];
        // Авто-инкремент пропускаем при INSERT (PK с EXTRA auto_increment)
        if (strpos(strtolower($c['EXTRA']), 'auto_increment') !== false && $v === '') continue;
        if ($v === '' && $c['IS_NULLABLE'] === 'YES') $v = null;
        $data[$name] = $v;
    }
    return $data;
}

try {
    if ($action === 'insert') {
        $data = form_value($columns, $_POST);
        if ($data) {
            $cols = array_keys($data);
            $placeholders = array_map(fn($c) => ':' . $c, $cols);
            $sql = "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $placeholders) . ")";
            $st = $pdo->prepare($sql);
            foreach ($data as $k => $v) $st->bindValue(':' . $k, $v);
            $st->execute();
            $msg = 'Запись добавлена.';
        }
    } elseif ($action === 'update' && $pk) {
        $pkv = $_POST[$pk] ?? null;
        if ($pkv !== null) {
            $data = form_value($columns, $_POST);
            // Из обновления убираем сам PK
            unset($data[$pk]);
            if ($data) {
                $sets = [];
                foreach ($data as $k => $_) $sets[] = "`$k` = :$k";
                $sql = "UPDATE `$table` SET " . implode(',', $sets) . " WHERE `$pk` = :__pk";
                $st = $pdo->prepare($sql);
                foreach ($data as $k => $v) $st->bindValue(':' . $k, $v);
                $st->bindValue(':__pk', $pkv);
                $st->execute();
                $msg = 'Запись обновлена.';
            }
        }
    } elseif ($action === 'delete' && $pk) {
        $pkv = $_POST[$pk] ?? null;
        if ($pkv !== null) {
            $st = $pdo->prepare("DELETE FROM `$table` WHERE `$pk` = :p");
            $st->execute([':p' => $pkv]);
            $msg = 'Запись удалена.';
        }
    }
} catch (Throwable $e) {
    $msg = 'Ошибка: ' . $e->getMessage();
    $msg_type = 'err';
}

/* ---------- Получаем данные таблицы ---------- */
$rows = $pdo->query("SELECT * FROM `$table` ORDER BY `$pk` DESC LIMIT 200")->fetchAll();

/* ---------- Режим формы (новая / редактирование) ---------- */
$edit_id = $_GET['edit'] ?? null;
$edit_row = null;
if ($edit_id !== null && $pk) {
    $st = $pdo->prepare("SELECT * FROM `$table` WHERE `$pk` = :p");
    $st->execute([':p' => $edit_id]);
    $edit_row = $st->fetch();
}
$is_new = isset($_GET['new']);

require __DIR__ . '/header.php';
?>

<h1 class="admin-h1">📁 Таблица <code><?= e($table) ?></code></h1>

<?php if ($msg): ?>
<div class="admin-msg admin-msg-<?= e($msg_type) ?>"><?= e($msg) ?></div>
<?php endif; ?>

<div class="admin-toolbar">
    <a href="?t=<?= e($table) ?>&new=1" class="btn btn-primary">+ Добавить запись</a>
    <span class="admin-toolbar-info">Записей: <?= count($rows) ?> (показано до 200)</span>
</div>

<?php if ($is_new || $edit_row): ?>
<!-- Форма создания/редактирования -->
<form method="post" class="admin-form">
    <h2 class="admin-h2"><?= $edit_row ? 'Редактирование записи' : 'Новая запись' ?></h2>
    <input type="hidden" name="_action" value="<?= $edit_row ? 'update' : 'insert' ?>">
    <?php if ($edit_row): ?>
        <input type="hidden" name="<?= e($pk) ?>" value="<?= e($edit_row[$pk]) ?>">
    <?php endif; ?>

    <div class="admin-form-grid">
        <?php foreach ($columns as $c):
            $name     = $c['COLUMN_NAME'];
            $type     = strtolower($c['DATA_TYPE']);
            $col_type = $c['COLUMN_TYPE'];
            $isPk     = $c['COLUMN_KEY'] === 'PRI';
            $isAuto   = strpos(strtolower($c['EXTRA']), 'auto_increment') !== false;
            $val      = $edit_row[$name] ?? '';

            // Скрытое поле PK уже выше
            if ($edit_row && $isPk) continue;
            // Не показываем auto_increment при создании
            if (!$edit_row && $isAuto) continue;
        ?>
        <div class="admin-form-field">
            <label>
                <?= e($name) ?>
                <?php if ($c['IS_NULLABLE'] === 'NO' && !$isAuto): ?><span class="req">*</span><?php endif; ?>
            </label>
            <?php
            // Поле в зависимости от типа
            if (preg_match('/^enum\((.+)\)$/i', $col_type, $m)) {
                // Парсим значения enum
                preg_match_all("/'([^']*)'/", $m[1], $vm);
                $options = $vm[1];
                ?>
                <select name="<?= e($name) ?>">
                    <?php if ($c['IS_NULLABLE'] === 'YES'): ?><option value="">(пусто)</option><?php endif; ?>
                    <?php foreach ($options as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= $val === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php
            } elseif (in_array($type, ['text','mediumtext','longtext'])) {
                ?><textarea name="<?= e($name) ?>" rows="3"><?= e($val) ?></textarea><?php
            } elseif (in_array($type, ['date'])) {
                ?><input type="date" name="<?= e($name) ?>" value="<?= e($val) ?>"><?php
            } elseif (in_array($type, ['datetime','timestamp'])) {
                $dv = $val ? str_replace(' ', 'T', substr($val, 0, 16)) : '';
                ?><input type="datetime-local" name="<?= e($name) ?>" value="<?= e($dv) ?>"><?php
            } elseif (in_array($type, ['time'])) {
                ?><input type="time" name="<?= e($name) ?>" value="<?= e($val) ?>"><?php
            } elseif (in_array($type, ['int','tinyint','smallint','mediumint','bigint','decimal','float','double'])) {
                $step = in_array($type, ['decimal','float','double']) ? 'any' : '1';
                ?><input type="number" step="<?= $step ?>" name="<?= e($name) ?>" value="<?= e($val) ?>"><?php
            } else {
                ?><input type="text" name="<?= e($name) ?>" value="<?= e($val) ?>"><?php
            }
            ?>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="btn btn-primary">
            <?= $edit_row ? 'Сохранить изменения' : 'Создать запись' ?>
        </button>
        <a href="?t=<?= e($table) ?>" class="btn btn-outline">Отмена</a>
    </div>
</form>
<?php endif; ?>

<!-- Таблица данных -->
<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <?php foreach ($columns as $c): ?>
                    <th><?= e($c['COLUMN_NAME']) ?></th>
                <?php endforeach; ?>
                <th class="admin-actions-col">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="<?= count($columns) + 1 ?>" class="admin-empty">Записей нет</td></tr>
            <?php else: foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($columns as $c):
                        $v = $row[$c['COLUMN_NAME']] ?? '';
                        $disp = mb_strlen((string)$v) > 80 ? mb_substr($v, 0, 77) . '…' : $v;
                    ?>
                        <td><?= e($disp) ?></td>
                    <?php endforeach; ?>
                    <td class="admin-actions">
                        <?php if ($pk): ?>
                        <a href="?t=<?= e($table) ?>&edit=<?= e($row[$pk]) ?>" class="admin-act admin-act-edit">✎</a>
                        <form method="post" style="display:inline" onsubmit="return confirm('Удалить запись?')">
                            <input type="hidden" name="_action" value="delete">
                            <input type="hidden" name="<?= e($pk) ?>" value="<?= e($row[$pk]) ?>">
                            <button type="submit" class="admin-act admin-act-del">×</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/footer.php'; ?>
