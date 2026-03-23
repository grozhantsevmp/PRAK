# Гибридная система управления библиотекой

## Описание
Проект демонстрирует интеграцию легаси (PHP + SOAP + SQL + XSLT) и современного Node.js API с фронтендом.

## Запуск
1. Установить зависимости Node.js:
   ```bash
   npm install
   ```
2. Инициализировать БД легаси:
   ```bash
   php php/setup.php
   ```
3. Запустить PHP-сервер (в корне проекта):
   ```bash
   php -S localhost:8080
   ```
4. Запустить Node.js API:
   ```bash
   npm start
   ```
5. Открыть в браузере:
   - Node фронтенд: http://localhost:3000
   - SOAP WSDL: http://localhost:8080/php/soap-server.php?wsdl
   - Admin: http://localhost:3000/php/admin.php (или http://localhost:8080/php/admin.php)

## Эндпойнты
- `GET /api/physical/books?author=&inventory_number=`
- `POST /api/physical/loan` (JSON `{inventory_number, reader_card}`)
- `GET /api/digital/resources`
- `POST /api/digital/download` (JSON `{resourceId, userId}`)
- `GET /api/internal/overdue-report`
- `GET /php/report.php?type=overdue` (HTML с XSLT)
- `GET /php/report.php?type=overdue&raw=1` (чистый XML)
