<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация — Сказочный Лес</title>
    <link rel="stylesheet" href="Styles.css">
</head>
<body class="modal-page">

    <div class="modal">
        <a href="Index.html" class="modal-close">✕</a>

        <div class="modal-logo"><img src="img/Logo.png" alt=""></div>

        <h1>Вход в аккаунт</h1>
        <p class="modal-subtitle">Добро пожаловать в личный кабинет</p>

        <?php
        @session_start();
        $errors = $_SESSION['flash']['login_errors'] ?? null;
        $data   = $_SESSION['flash']['login_data']   ?? [];
        unset($_SESSION['flash']['login_errors'], $_SESSION['flash']['login_data']);
        ?>
        <?php if (!empty($errors)): ?>
        <div class="form-errors">
            <?php foreach ($errors as $e): ?>
                <div>• <?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="post" action="auth/login.php" data-validate novalidate>
            <div class="field">
                <label class="field-label">Email или логин</label>
                <div class="input-with-icon">
                    <span class="icon">✉</span>
                    <input type="text" name="email" placeholder="example@mail.ru или логин"
                           value="<?= htmlspecialchars($data['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="field">
                <label class="field-label">Пароль</label>
                <div class="input-with-icon">
                    <span class="icon">🔒</span>
                    <input type="password" name="password" placeholder="••••••••" required>
                    <span class="toggle-eye" onclick="
                        const i = this.previousElementSibling;
                        i.type = i.type === 'password' ? 'text' : 'password';
                    ">👁</span>
                </div>
            </div>

            <div class="modal-options">
                <label class="remember">
                    <input type="checkbox">
                    Запомнить меня
                </label>
                <a href="#" class="forgot">Забыли пароль?</a>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Войти</button>
        </form>

        <div class="modal-footer-text">
            <div class="muted">Ещё нет аккаунта?</div>
            <a href="Register.php" class="btn btn-outline btn-full">Зарегистрироваться</a>
        </div>
    </div>

    <script src="js/validation.js"></script>
</body>
</html>
