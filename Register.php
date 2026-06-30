<?php
@session_start();
$errors = $_SESSION['flash']['register_errors'] ?? null;
$data   = $_SESSION['flash']['register_data']   ?? [];
unset($_SESSION['flash']['register_errors'], $_SESSION['flash']['register_data']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Сказочный Лес</title>
    <link rel="stylesheet" href="Styles.css">
</head>
<body class="modal-page dark">

    <div class="modal">
        <a href="Index.html" class="modal-close">✕</a>

        <div class="modal-logo"><img src="img/Logo.png" alt=""></div>

        <h1>Регистрация</h1>
        <p class="modal-subtitle">Создайте аккаунт для отслеживания заявок</p>

        <?php if (!empty($errors)): ?>
        <div class="form-errors">
            <?php foreach ($errors as $e): ?>
                <div>• <?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="post" action="auth/register.php" data-validate novalidate>
            <div class="field">
                <label class="field-label">Имя</label>
                <div class="input-with-icon">
                    <span class="icon">👤</span>
                    <input type="text" name="first_name" placeholder="Ваше имя"
                           value="<?= htmlspecialchars($data['first_name'] ?? '') ?>" required>
                </div>
            </div>

            <div class="field">
                <label class="field-label">Фамилия</label>
                <div class="input-with-icon">
                    <span class="icon">👤</span>
                    <input type="text" name="last_name" placeholder="Ваша фамилия"
                           value="<?= htmlspecialchars($data['last_name'] ?? '') ?>" required>
                </div>
            </div>

            <div class="field">
                <label class="field-label">Электронная почта</label>
                <div class="input-with-icon">
                    <span class="icon">✉</span>
                    <input type="email" name="email" placeholder="example@mail.ru"
                           value="<?= htmlspecialchars($data['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="field">
                <label class="field-label">Телефон</label>
                <div class="input-with-icon">
                    <span class="icon">📞</span>
                    <input type="tel" name="phone" placeholder="+7 (___) ___-__-__"
                           value="<?= htmlspecialchars($data['phone'] ?? '') ?>" required>
                </div>
            </div>

            <div class="field">
                <label class="field-label">Пароль</label>
                <div class="input-with-icon">
                    <span class="icon">🔒</span>
                    <input type="password" name="password" placeholder="Минимум 8 символов"
                           data-min-length="8" required>
                    <span class="toggle-eye" onclick="
                        const i = this.previousElementSibling;
                        i.type = i.type === 'password' ? 'text' : 'password';
                    ">👁</span>
                </div>
            </div>

            <div class="checkbox-row" style="margin-bottom: 20px;">
                <input type="checkbox" id="consent" name="consent" data-required="1" checked>
                <label for="consent">Согласен(на) на обработку персональных данных</label>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Зарегистрироваться</button>
        </form>

        <div class="modal-footer-text">
            <div class="muted">
                Уже есть аккаунт? <a href="Login.php" style="color: var(--color-primary); font-weight: 600;">Войти</a>
            </div>
        </div>
    </div>

    <script src="js/validation.js"></script>
</body>
</html>
