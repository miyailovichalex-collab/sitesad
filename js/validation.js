/**
 * Валидация форм авторизации и регистрации
 * Маски ввода, проверка пустых полей, проверка email
 */

(function () {
    'use strict';

    // ===== Маска для телефона: +7 (XXX) XXX-XX-XX =====
    function applyPhoneMask(input) {
        function format(digits) {
            digits = digits.replace(/\D/g, '');
            // если человек начал с 8 — заменим на 7
            if (digits.length && (digits[0] === '8' || digits[0] === '9')) {
                if (digits[0] === '8') digits = '7' + digits.slice(1);
            }
            // первая цифра всегда 7
            if (!digits.length) return '';
            if (digits[0] !== '7') digits = '7' + digits;
            digits = digits.slice(0, 11);

            let out = '+7';
            if (digits.length > 1)  out += ' (' + digits.slice(1, 4);
            if (digits.length >= 4) out += ') ' + digits.slice(4, 7);
            if (digits.length >= 7) out += '-'  + digits.slice(7, 9);
            if (digits.length >= 9) out += '-'  + digits.slice(9, 11);
            return out;
        }

        input.addEventListener('input', function () {
            input.value = format(input.value);
        });
        input.addEventListener('focus', function () {
            if (!input.value) input.value = '+7 (';
        });
        input.addEventListener('blur', function () {
            if (input.value === '+7 (' || input.value === '+7') input.value = '';
        });
    }

    // ===== Утилиты =====
    function showError(input, msg) {
        clearError(input);
        input.classList.add('field-invalid');
        const err = document.createElement('div');
        err.className = 'field-error';
        err.textContent = msg;
        input.parentElement.appendChild(err);
    }

    function clearError(input) {
        input.classList.remove('field-invalid');
        const old = input.parentElement.querySelector('.field-error');
        if (old) old.remove();
    }

    function isEmail(v) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
    }

    function isPhoneFilled(v) {
        const d = v.replace(/\D/g, '');
        return d.length === 11;
    }

    // ===== Подключаем маску ко всем телефонам =====
    document.querySelectorAll('input[type="tel"], input[name="phone"]').forEach(applyPhoneMask);

    // ===== Валидация при сабмите =====
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            let ok = true;

            // Очистим все ошибки
            form.querySelectorAll('.field-error').forEach(n => n.remove());
            form.querySelectorAll('.field-invalid').forEach(n => n.classList.remove('field-invalid'));

            // Все поля с required
            form.querySelectorAll('input, select, textarea').forEach(function (input) {
                const value = input.value.trim();

                // Пропускаем кнопки и чекбоксы (для них своя логика)
                if (input.type === 'submit' || input.type === 'button') return;

                // Чекбокс согласия
                if (input.type === 'checkbox' && input.dataset.required === '1') {
                    if (!input.checked) {
                        ok = false;
                        const label = input.closest('label') || input.parentElement;
                        label.classList.add('field-invalid');
                    }
                    return;
                }

                // Поле должно быть заполнено
                if (input.required && !value) {
                    showError(input, 'Поле обязательно для заполнения');
                    ok = false;
                    return;
                }

                // Email
                if (input.type === 'email' && value && !isEmail(value)) {
                    showError(input, 'Введите корректный email');
                    ok = false;
                    return;
                }

                // Телефон
                if ((input.type === 'tel' || input.name === 'phone') && value && !isPhoneFilled(value)) {
                    showError(input, 'Введите номер целиком');
                    ok = false;
                    return;
                }

                // Пароль — минимум 8 символов
                if (input.type === 'password' && input.dataset.minLength) {
                    const min = parseInt(input.dataset.minLength, 10);
                    if (value.length < min) {
                        showError(input, 'Минимум ' + min + ' символов');
                        ok = false;
                        return;
                    }
                }
            });

            if (!ok) {
                e.preventDefault();
                const first = form.querySelector('.field-invalid');
                if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    // ===== Снятие подсветки при наборе =====
    document.querySelectorAll('form[data-validate] input, form[data-validate] select, form[data-validate] textarea').forEach(function (input) {
        input.addEventListener('input',  () => clearError(input));
        input.addEventListener('change', () => clearError(input));
    });
})();
