# Hunan Kurbon Kazakhstan — сайт и база данных

Сайт строительной компании с портфолио объектов, формой заявки, CRM для менеджеров и уведомлениями о новых заявках в Telegram.

Стек: PHP 8 + MySQL 8 без фреймворков, PDO с подготовленными запросами, ванильный HTML/CSS/JS.

## Запуск локально

```bash
brew install php mysql            # один раз
brew services start mysql

mysql -u root -e "CREATE DATABASE kurbon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root kurbon < database/schema.sql
mysql -u root kurbon < database/demo-data.sql   # демо-заявки, только локально

cp config.example.php config.local.php          # локально можно поставить 'debug' => true
php tools/create-employee.php                   # создать себе вход в панель

php -S localhost:8000
```

- Сайт: http://localhost:8000
- Панель сотрудника: http://localhost:8000/admin/

Выкладка на хостинг описана в [DEPLOY.md](DEPLOY.md).

## Структура

```
kurbon-site/
├── index.php            главная (проекты и новости из БД, форма заявки)
├── project.php          страница проекта: project.php?slug=silk-road
├── admin/
│   ├── login.php        вход сотрудников
│   ├── requests.php     CRM заявок
│   └── logout.php
├── api/
│   ├── request.php          приём заявки с формы → БД → Telegram
│   └── request-status.php   смена статуса заявки из панели
├── lib/                 подключение к БД, сессии, CSRF, Telegram, общие функции
├── partials/            шапка и подвал публичных страниц
├── tools/               консольные скрипты: создать сотрудника, проверить бота
├── database/
│   ├── schema.sql       таблицы и данные о компании
│   ├── demo-data.sql    демо-клиенты и демо-заявки (не для рабочего сайта)
│   └── queries.sql      примеры запросов
├── assets/              CSS, JS, картинки, видео, шрифты
├── config.example.php   образец настроек (копируется в config.local.php)
└── storage/logs/        лог ошибок (создаётся сам)
```

## Безопасность

- Пароли сотрудников хранятся только как хеш (`password_hash`).
- Все запросы к БД подготовленные (PDO).
- Вход: новый id сессии после входа, cookie `HttpOnly` + `SameSite`, ограничение попыток с одного IP.
- Изменяющие действия в панели защищены CSRF-токеном.
- Форма заявки: проверка на сервере, поле-ловушка для ботов, лимит заявок с одного IP.
- Пароль от БД и токен бота лежат в `config.local.php`, который не попадает в git.

## Источники

- Данные о компаниях и проектах — альбом Chinabuilder.pdf (сведения на 10.11.2026).
- Шрифт Medeo — DNF Studio, https://github.com/DNFDEVS/medeo-font (SIL Open Font License 1.1).
