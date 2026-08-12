# Symfony Workflow Lesson

Docker-окружение для Symfony: **PHP 8.5** (FPM) + **nginx 1.29** + **PostgreSQL 18**.

## Требования

- Docker Engine 24+
- Docker Compose v2

## Быстрый старт

### 1. Собрать и запустить контейнеры

```bash
docker compose build --pull
docker compose up -d
```

### 2. Установить Symfony (если проект ещё пустой)

```bash
docker compose run --rm composer create-project symfony/skeleton:"8.1.*" tmp
docker compose run --rm php sh -c 'shopt -s dotglob && mv tmp/* tmp/.[!.]* . 2>/dev/null || true && rmdir tmp'
```

### 3. Открыть приложение

http://localhost:8080

## Полезные команды

```bash
# Symfony Console
docker compose exec php bin/console

# Composer
docker compose exec php composer install

# PostgreSQL (из хоста)
# host: localhost, port: 5432, db/user/password: app

# Doctrine (если ещё не установлен)
docker compose exec php composer require symfony/orm-pack

# Остановить окружение
docker compose down

# Остановить и удалить данные БД
docker compose down -v
```

## Структура

```
docker/
├── nginx/default.conf   # конфигурация nginx для Symfony
└── php/
    ├── Dockerfile       # PHP 8.5-FPM (Alpine) + расширения
    └── conf.d/          # настройки PHP
```

## Расширения PHP

- intl, pdo_pgsql, zip, opcache (встроен в PHP 8.5)
- Composer 2.x

Xdebug и APCu можно добавить позже при необходимости (в этой сети PECL недоступен при сборке образа).
