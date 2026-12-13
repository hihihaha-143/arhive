# Архив личных дел

Учёт личных дел архива: стеллажи, полки, коробки, тома, заявки сотрудников, сроки хранения
и уничтожение. Локальный контур, без доступа в интернет.

## Стек

- **Бэкенд:** Laravel 13 (PHP 8.5), MySQL 8, Laravel Fortify (сессии), Inertia.js
- **Фронтенд:** React 19 + TypeScript + Tailwind CSS 4, Vite
- **Всё в одном приложении** `back/`: Inertia-страницы лежат в `back/resources/js`.

## Запуск

```bash
./dev.sh
```

- приложение: http://localhost:8000 (Vite на :5173 работает как dev-сервер ассетов)
- MySQL в этой WSL слушает **127.0.0.1:3307** (не 3306), база `arhive`, пользователь `arhive`

## Вход

- администратор: логин `admin`, пароль `arhive2026` (заводится сидером, меняется в настройках)
- регистрации нет: аккаунтов ровно столько, сколько создаст администратор

## Заявитель

Вход не нужен. На странице входа — кнопка **«Оставить заявку»**: модальное окно на 5 полей
(ФИО, отдел, какое дело поднять, срок, причина). После отправки открывается страница статуса
`/r/{token}`; номер заявки имеет вид `З-2026-0001`. Токен — единственный доступ к заявке.

## Доступ из локальной сети

WSL2 живёт за NAT: с других машин приложение видно только после проброса порта.
Готовая инструкция и скрипт — `ops/lan-access.md` и `ops/lan-access.ps1`.

```powershell
# PowerShell от администратора: проброс 0.0.0.0:8000 -> IP WSL
powershell -ExecutionPolicy Bypass -File .\ops\lan-access.ps1
```

Проверка: с другой машины открыть `http://<сетевой IP>:8000`.

## Демо-данные

Интерфейс не должен выглядеть пустым, поэтому есть наполнение «рыбой»:

```bash
cd back
php artisan db:seed --class=DemoSeeder          # всё демо: заявки, коробки
php artisan db:seed --class=DemoRequestSeeder   # только 12 заявок во всех статусах
php artisan db:seed --class=DemoBoxSeeder       # только 75 коробок
php artisan migrate:fresh --seed                # сброс к чистой базе (только справочники)
```

Ни один демо-сидер **не** входит в `DatabaseSeeder`: на боевой базе они сами не запустятся.
Список наполнения растёт вместе с функциональностью — дела и выдачи появятся со своими
таблицами (п.4, п.6), акты — в п.7.

## Проверки

```bash
wsl -d Ubuntu -- bash /mnt/c/<путь>/scripts/p1-verify.sh   # сквозная HTTP-проверка каркаса
cd back && php artisan test                                # тесты
```

## Структура

```text
back/
  app/Http/Controllers/PublicRequestController.php   публичная заявка + статус
  app/Http/Controllers/Admin/PageController.php      разделы админки
  app/Models/{User,Department,Employee,ArchiveRequest}.php
  resources/js/pages/Auth/Login.tsx                  вход + модалка заявки
  resources/js/pages/Public/RequestStatus.tsx        статус по токену
  resources/js/pages/Admin/                          дашборд, заявки, заглушки разделов
  resources/js/Layouts/AdminLayout.tsx
  routes/web.php
_legacy/                                             прежний SPA на Sanctum: локально, вне git и сборки
```
