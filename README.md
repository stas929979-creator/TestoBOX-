# 🌻 Счастливый фермер (Happy Farmer)

Онлайн-игра фермер на **PHP + JavaScript + MySQL/MariaDB + CSS**.

Сажай семена на грядках, жди пока вырастет урожай, собирай его в амбар
и продавай на рынке за монеты. За сбор урожая начисляется опыт (XP) и растёт
уровень фермера, открывая новые культуры.

## Стек

- **Backend:** PHP 8.3 (без фреймворка), PDO, JSON API
- **База данных:** MySQL / MariaDB
- **Frontend:** ванильный JavaScript (fetch/AJAX), CSS
- **Аутентификация:** сессии PHP, пароли через `password_hash`

## Структура

```
config.php        конфигурация БД (переопределяется через ENV)
db.php            общее PDO-соединение
schema.sql        схема БД + справочник культур (идемпотентно)
init_db.php       применяет schema.sql
index.php         игровая страница (HTML-оболочка)
assets/css        стили
assets/js         игровая логика на клиенте
api/              JSON-эндпоинты: register, login, logout, state, plant, harvest, sell
```

## Запуск (локальная разработка)

Требуется PHP CLI с расширением `pdo_mysql` и запущенный MySQL/MariaDB.

```bash
# 1. Создать БД и пользователя (один раз)
sudo mariadb -e "CREATE DATABASE IF NOT EXISTS happy_farmer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'farmer'@'localhost' IDENTIFIED BY 'farmer_pass';
GRANT ALL PRIVILEGES ON happy_farmer.* TO 'farmer'@'localhost'; FLUSH PRIVILEGES;"

# 2. Применить схему
php init_db.php

# 3. Запустить сервер разработки
php -S 127.0.0.1:8080 -t .
```

Открой <http://127.0.0.1:8080/> в браузере, зарегистрируй фермера и играй.

## Настройка через переменные окружения

| Переменная | По умолчанию   |
|------------|----------------|
| `DB_HOST`  | `localhost`    |
| `DB_PORT`  | `3306`         |
| `DB_NAME`  | `happy_farmer` |
| `DB_USER`  | `farmer`       |
| `DB_PASS`  | `farmer_pass`  |

## Игровой цикл

1. **Регистрация** — новый фермер получает 100 монет и поле 3×4 (12 грядок).
2. **Магазин** — выбери культуру (стоимость семян, время роста, урожай, цена продажи).
3. **Посадка** — кликни по пустой грядке; списывается стоимость семян.
4. **Рост** — на грядке идёт обратный отсчёт до созревания.
5. **Сбор** — созревшая грядка даёт урожай в амбар и XP.
6. **Продажа** — продай урожай из амбара за монеты.
