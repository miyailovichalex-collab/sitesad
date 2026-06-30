# Сказочный Лес — Backend

## Установка (OpenServer + phpMyAdmin)

### 1. Импорт базы
1. Запусти OpenServer
2. Открой phpMyAdmin (http://localhost/phpmyadmin)
3. Создай новую БД с именем `private_kindergarten` (charset `utf8mb4_unicode_ci`)
4. Выбери её, перейди на вкладку **Импорт**
5. Загрузи файл `private_kindergarten__ITOG_.sql`

### 2. Размещение сайта
Помести всю папку `SITE_SAD` в `OpenServer/domains/` 
например: `OpenServer/domains/kindergarten.local/`

Затем в OpenServer **перезапусти сервер** (трей → значок → Перезапустить).

Открой в браузере: `http://kindergarten.local/Index.html`

### 3. Настройка БД (если нужно)
Параметры подключения в `config.php` (по умолчанию для OpenServer):
```
DB_HOST = localhost
DB_NAME = private_kindergarten
DB_USER = root
DB_PASS = '' (пустой)
```

## Тестовые пользователи

В БД пароли в дампе вида `hashed_password_N` (не настоящие хеши).
Для входа в существующие аккаунты вводи в поле email **логин** из таблицы users,
а в пароль — соответствующий `hashed_password_N`:

| Email (login)        | Пароль              | Роль   |
|----------------------|---------------------|--------|
| parent_ivanov        | hashed_password_1   | parent |
| parent_smirnov       | hashed_password_2   | parent |
| parent_petrov        | hashed_password_3   | parent |
| admin_kindergarten   | hashed_password_9   | admin  |

> Новые пользователи, регистрирующиеся через форму, получают нормальный bcrypt-хеш.

## Структура проекта

```
SITE_SAD/
├── *.html              ← публичные страницы
├── Login.php           ← страница входа (бывшая Login.html)
├── Register.php        ← страница регистрации (бывшая Register.html)
├── account.php         ← личный кабинет родителя
├── config.php          ← подключение к БД
├── functions.php       ← общие функции/валидация/доступ
├── Styles.css          ← стили сайта (+ валидация + Disney блок)
├── js/
│   ├── validation.js   ← маски ввода, проверка форм
│   └── disney.js       ← подключение Disney API
├── auth/
│   ├── login.php       ← обработка входа
│   ├── register.php    ← обработка регистрации
│   └── logout.php
├── admin/
│   ├── index.php       ← главная админки
│   ├── table.php       ← CRUD по таблицам
│   ├── view.php        ← просмотр представлений
│   ├── header.php      ← общий шаблон
│   ├── footer.php
│   └── admin.css       ← стили админки
└── img/                ← картинки сайта
```

## Что реализовано

### 1. Авторизация и регистрация
- Маска ввода для телефона: `+7 (XXX) XXX-XX-XX`
- JS-валидация: пустые поля, email-формат, длина пароля
- Серверная валидация в PHP (на случай обхода JS)
- Хеширование паролей через `password_hash()` (bcrypt)
- Защита от SQL-инъекций через PDO с prepared statements
- Сессии PHP для авторизации

### 2. Личный кабинет (account.php)
Для роли `parent` отображает:
- Профиль родителя
- Список детей с возрастной группой
- Договоры
- История платежей
- Посещаемость
- Расписание группы первого ребёнка

### 3. Админ-панель (admin/)
Доступна только role=`admin`. Содержит:
- **Все таблицы БД** (14 шт.) с возможностью CRUD: 
  age_groups, allergies, attendance, children, child_allergies, classes,
  contracts, daily_schedule, groups, parents, payments, programs, staff, users
- **Все представления** (5 шт.) только для просмотра:
  v_active_pupils, v_caregivers_by_groups, v_children_by_age_group,
  v_children_with_allergies, v_parents_with_debt
- Универсальная форма создания/редактирования с автоопределением типа полей
  (date, time, number, enum, text, varchar и т.д.)

### 4. Disney API на главной
- Подключение к https://api.disneyapi.dev/character
- Вывод 8 случайных персонажей (страница 1-50)
- Кнопка «Обновить» для перезагрузки
- Карточки с изображениями и названиями фильмов
- Скелетоны при загрузке, обработка ошибок

## Точки входа

- `/Index.html` — главная (с блоком Disney)
- `/Login.php` — вход
- `/Register.php` — регистрация
- `/account.php` — личный кабинет
- `/admin/index.php` — админ-панель
