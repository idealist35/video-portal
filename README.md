# Video Portal

PHP-портал для видео-контента с аутентификацией, подписками и стримингом через Cloudflare R2.

## Требования

- PHP 8.0+
- Расширения: `pdo_sqlite`, `curl`, `mbstring` (обычно включены по умолчанию)

### Установка PHP

**macOS:**

```bash
# Через Homebrew (рекомендуется)
brew install php

# Проверить
php -v
```

**Ubuntu / Debian:**

```bash
sudo apt update
sudo apt install php php-sqlite3 php-curl php-mbstring
```

**Windows:**

```bash
# Через Chocolatey
choco install php

# Или через Scoop
scoop install php
```

Или скачать с https://windows.php.net/download — распаковать, добавить в PATH.

**Проверка что всё установлено:**

```bash
php -m | grep -E 'pdo_sqlite|curl|mbstring'
```

Должны отобразиться все три расширения.

## Быстрый старт

```bash
# 1. Клонировать репо
git clone <repo-url> video-portal
cd video-portal

# 2. Скачать Composer (если нет глобально)
curl -sS https://getcomposer.org/installer | php

# 3. Установить зависимости
php composer.phar install

# 4. Создать .env из шаблона и заполнить
cp .env.example .env

# 5. Запустить dev-сервер
php -S localhost:8080 -t public public/index.php
```

Открыть http://localhost:8080 — портал готов. SQLite-база создастся автоматически при первом запросе.

## Миграции БД

- SQL-миграции хранятся в `migrations/*.sql`.
- При старте приложения они применяются автоматически один раз (таблица `schema_migrations`).
- Для production это значит: деплоите код — миграции применятся на первом HTTP-запросе.

## Конфигурация (.env)

| Переменная | Описание |
|---|---|
| `SITE_TITLE` | Название портала |
| `SITE_URL` | Публичный URL (для ссылок в email) |
| `R2_ACCOUNT_ID` | Cloudflare Account ID |
| `R2_ACCESS_KEY` | R2 API Token — Access Key |
| `R2_SECRET_KEY` | R2 API Token — Secret Key |
| `R2_BUCKET` | Имя R2 bucket |
| `SMTP_HOST` | SMTP-сервер |
| `SMTP_PORT` | SMTP-порт (587 для TLS) |
| `SMTP_USER` | SMTP логин |
| `SMTP_PASS` | SMTP пароль |
| `SMTP_FROM_EMAIL` | Email отправителя |
| `API_ADMIN_TOKEN` | Токен для REST API (используется Cursor Skill). Пустой - API закрыт |
| `AUTH_METHODS` | Способы входа через запятую: `phone` (номер Banglalink, страницы подписки, языки EN и BN), `password` (вход по паролю, регистрация, восстановление). По умолчанию `phone` |
| `SP_BASE_URL` | Адрес papi SP (хост TDS, `https://fordragopro.com`) для оплаты через Cloud 7 |
| `SP_API_URL` | Адрес REST SP (`https://notify.udmprovider.com`) для отписки |
| `BL_SP_SERVICE` | ServiceId Cloud 7, он же `billing_codename` контента в SP |
| `BL_DEFAULT_PID`, `BL_DEFAULT_OFFER_ID` | Паб и оффер для органики (вход без клика из ссылки). Кнопка Continue есть только при заданных `SP_BASE_URL`, `BL_SP_SERVICE` и этих двух; отписке нужны `SP_API_URL` и `BL_SP_SERVICE` |

Без R2/SMTP портал работает: каталог доступен, просто видео не стримятся и email не отправляются.

## Структура проекта

```
video-portal/
├── public/            # webroot (nginx/dev-server root)
│   ├── index.php      # единый роутер
│   └── assets/        # CSS, JS
├── api/               # REST API (videos, users, stats)
├── includes/          # ядро (config, db, auth, r2, mailer)
├── templates/         # HTML-шаблоны страниц
├── emails/            # HTML-шаблоны писем
├── data/              # SQLite база (создаётся автоматически)
├── .env               # креды (не в репо)
└── .env.example       # шаблон кредов
```

## REST API

Все запросы требуют заголовок `Authorization: Bearer <API_ADMIN_TOKEN>`.

| Метод | Endpoint | Описание |
|---|---|---|
| GET | `/api/videos` | Список видео |
| POST | `/api/videos` | Создать видео |
| PUT | `/api/videos/{id}` | Обновить видео |
| DELETE | `/api/videos/{id}` | Удалить видео |
| GET | `/api/videos/{id}/url` | Presigned URL для скачивания |
| POST | `/api/videos/upload-url` | Presigned URL для загрузки в R2 |
| GET | `/api/users` | Список пользователей |
| POST | `/api/users` | Создать пользователя |
| PUT | `/api/users/{id}` | Обновить / продлить подписку |
| GET | `/api/login-blocks` | Устройства, заблокированные за 3 номера без подписки (блок живёт 24 часа) |
| DELETE | `/api/login-blocks/{ref}` | Снять блок по коду с экрана абонента |
| DELETE | `/api/users/{id}` | Удалить пользователя |
| GET | `/api/stats` | Общая статистика |
| GET | `/api/stats/videos` | Статистика по видео |
| GET | `/api/stats/users` | Активность пользователей |

Поля абонента Banglalink в `/api/users`: `source` = `bl`, `phone` (номер, хранится как `8801XXXXXXXXX`),
`subscription_until`, `subscription_started_at` (дата и время, например `2026-12-14 18:00:00` или ISO 8601 с зоной;
без зоны читается в `SITE_TIMEZONE`, хранится в `SITE_TIMEZONE`), `subscription_status` (`active` или `inactive`),
`subscription_plan`. Если такой email или номер уже есть, POST отвечает 409 с `id` записи, где хранится номер (для `source` = `bl` номер ищется во всех написаниях); PUT с занятым email или номером тоже отвечает 409. `subscription_until` - дата продления Cloud 7: пока `subscription_status` = `active`, доступ держится ещё 12 часов после неё.

## Nginx (production)

```nginx
server {
    root /path/to/video-portal/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ ^/(data|includes|api|templates|emails) {
        deny all;
    }
}
```

## Cursor Skill

Портал управляется через Cursor Skill `video-portal`. Skill вызывает REST API для CRUD видео, управления пользователями и просмотра статистики.
