# Локальный Bitrix

Состав окружения:

- nginx: `http://localhost:8080`
- php-fpm с расширениями для Bitrix
- mysql 8.0: база `bitrix`, пользователь `bitrix`, пароль `bitrix`
- redis
- cron для агентов Bitrix
- phpMyAdmin: `http://localhost:8081`
- Mailpit: `http://localhost:8025`

## Запуск

```bash
cp .env.example .env
docker compose up -d --build
```

Файлы сайта должны лежать в `www/`.

## Подключение Bitrix к базе

В настройках Bitrix используйте:

- host: `mysql`
- database: `bitrix`
- user: `bitrix`
- password: `bitrix`

Важно: в мастере установки Bitrix не используйте `127.0.0.1` или `localhost`.
PHP работает в отдельном контейнере, поэтому `127.0.0.1` указывает на PHP-контейнер, а не на MySQL.

## Восстановление из бэкапа

1. Распакуйте файлы сайта из `BACKUP_prosmebel_04022026.tar` в `www/`.
2. Импортируйте дамп базы через phpMyAdmin или командой:

```bash
docker compose exec -T mysql mysql -uroot -proot bitrix < dump.sql
```

Если внутри архива есть только полный бэкап Bitrix, сначала распакуйте его и найдите дамп базы, обычно это файл с расширением `.sql` или `.sql.gz`.

## Полезные команды

```bash
docker compose ps
docker compose logs -f nginx php mysql
docker compose exec php php -v
docker compose exec php php -m
```
