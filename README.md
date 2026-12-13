# Архив личных дел

Учёт личных дел архива: стеллажи, полки, коробки, тома, заявки сотрудников, сроки хранения,
акты об уничтожении и выдача дел. Работает в локальной сети, без доступа в интернет.

- **Администратор архива** — закрытая панель: хранение, дела, заявки, выдачи, уничтожение, отчёты.
- **Заявитель** — без входа: кнопка «Оставить заявку» на странице входа, номер и ссылка на статус.

## Что умеет

| Раздел | Возможности |
|---|---|
| Хранение | схема 8 стеллажей × 4 полки, коробки с заполненностью по страницам, «на полу», вывод из использования |
| Дела | тома, карточка с историей изменений, фильтры и сортировка, массовые операции, корзина |
| Импорт | Excel, CSV, Word; шаблон `номер \| ФИО \| адрес` + опциональные колонки, дефолты, отчёт об ошибках |
| Экспорт | выбранные дела и отчёты в Excel / Word / PDF с шапкой организации |
| Заявки | приём без входа, номер `З-2026-0001`, статус по токену, бланк Word/PDF, скан подписанной заявки |
| Выдачи | том или комплект, срок возврата, просрочка, журнал с фильтрами и выгрузкой |
| Уничтожение | список к концу года по комплектам, акты `А-2026-0001` с неизменяемым снапшотом |
| Отчёты | полная опись, опись коробки, «истекает в N месяцев», «заявки за период», очередь больших выгрузок |
| Настройки | пользователи, отделы, сотрудники, сроки хранения, реквизиты и логотип |

## Стек

Laravel 13 (PHP 8.3+) · MySQL 8 · Fortify (сессии) · Inertia.js · React 19 + TypeScript ·
Tailwind CSS 4 · TanStack Table 8 · PhpSpreadsheet / PHPWord / DomPDF ·
spatie/laravel-activitylog · spatie/laravel-backup.

Одно приложение в `back/`: Inertia-страницы лежат в `back/resources/js/pages`.

## Требования

- PHP 8.3+ с расширениями `pdo_mysql`, `mbstring`, `zip`, `gd`, `intl`, `dom`
- Composer 2
- Node.js 20+ и npm
- MySQL 8 или MariaDB 10.11+

## Установка

```bash
cd back
cp .env.example .env      # указать DB_* и ARHIVE_ORG_*
composer install
php artisan key:generate
php artisan migrate --seed     # схема, администратор, справочники
npm install && npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

Открыть `http://<IP сервера>:8000`.

### Переменные `.env`

| Переменная | Зачем |
|---|---|
| `DB_*` | подключение к MySQL |
| `APP_TIMEZONE`, `DB_TIMEZONE` | часовой пояс приложения и сессии MySQL (должны совпадать со сдвигом сервера) |
| `ARHIVE_ORG_NAME`, `ARHIVE_ORG_RESPONSIBLE` | реквизиты для шапки документов (потом правятся в настройках) |
| `BACKUP_NETWORK_PATH` | путь к сетевой папке или внешнему диску для второй копии бэкапа |
| `BACKUP_KEEP_DAYS` | сколько дней хранить копии (по умолчанию 30) |
| `QUEUE_CONNECTION=database` | очередь для больших выгрузок |
| `LOG_CHANNEL=daily` | логи с ежедневной ротацией |

## Вход

- Логин `admin`, пароль `arhive2026` — создаётся сидером, **смените его** в настройках.
- Регистрации нет: пользователей создаёт администратор.
- Заявителю вход не нужен: на странице входа кнопка «Оставить заявку».

## Разработка

```bash
./dev.sh      # Laravel на :8000 + Vite на :5173
```

Если приложение в WSL, а смотреть нужно с Windows — работает `http://127.0.0.1:8000`.
Доступ с других машин сети требует проброса порта: см. `ops/lan-access.md`.

## Эксплуатация

**Планировщик** — одна строка в cron (каждую минуту):

```cron
* * * * * cd /path/to/back && php artisan schedule:run >> /dev/null 2>&1
```

По расписанию: пересчёт сроков (02:00), бэкап БД (02:30), очистка старых копий (03:00).

**Очередь** — большие выгрузки идут в фоне, нужен воркер:

```bash
cd back && php artisan queue:work
```

**Бэкапы** — `spatie/laravel-backup`, только база, два диска: локальный `backups`
и `backups_network` (путь из `BACKUP_NETWORK_PATH`).

**Проверка восстановления** — `ops/backup-verify.sh` разворачивает последнюю копию
в отдельную базу и сверяет количество строк:

```bash
php artisan backup:run --only-db
bash ops/backup-verify.sh
```

## Демо-данные

Чтобы интерфейс не был пустым:

```bash
cd back
php artisan db:seed --class=DemoSeeder     # заявки, коробки, дела, выдачи
php artisan migrate:fresh --seed           # сброс к чистой базе (только справочники)
```

Демо-сидеры **не** входят в `DatabaseSeeder` — на боевой базе сами не запустятся.

## Проверки

```bash
cd back
php artisan test              # 152 теста, 812 проверок
php artisan schedule:list     # что запустится по расписанию
```

Нагрузочная проверка на 4 000 дел входит в набор (`PerformanceTest`):
список ~80 мс, фильтр ~60 мс, массовая операция на 1 000 записей ~60 мс.

## Структура

```text
back/
  app/
    Http/Controllers/PublicRequestController.php        заявка без входа, статус, бланки
    Http/Controllers/Admin/
      DashboardController.php                           сводка
      StorageController.php, RackController.php, ShelfController.php, BoxController.php
      CaseController.php, CaseImportController.php, CaseExportController.php
      ArchiveRequestController.php                      админ-раздел заявок
      LoanController.php                                выдача и возврат
      DestructionController.php, DestructionActController.php
      ReportController.php, ExportController.php        отчёты и очередь выгрузок
      SettingsPageController.php, UserController.php, DirectoryController.php, SettingController.php
    Models/           ArchiveCase, ArchiveRequest, Box, Rack, Shelf, StoragePeriod,
                      Department, Employee, CaseLoan, DestructionAct, Setting, Export, AuthLog, User
    Exports/          DocumentBuilder, CasesExporter, RequestBlankExporter, DestructionExporter,
                      DestructionActExporter, ImportTemplateExporter
    Imports/          CasesImporter                       Excel / CSV / Word
    Jobs/             ExportJob                           большие выгрузки
    Reports/          InventoryDocument                   полная опись
    Support/          Dictionaries                        кэш справочников
    Console/Commands/ RecalcRetention.php                 cases:recalc-retention
  resources/js/pages/
    Auth/Login.tsx                                       вход + модалка заявки
    Public/RequestStatus.tsx                             статус по токену
    Admin/                                               дашборд, дела, заявки, хранение,
                                                         выдачи, уничтожение, отчёты, настройки
  routes/web.php                                         публичные и админские маршруты
docs/                 инструкции администратора и заявителя, документы, эксплуатация, границы
ops/                  проброс порта в локальную сеть, проверка восстановления бэкапа
```

## Ограничения

- **A1** — доступ с другой машины локальной сети проверяется на боевом ПК
  (на машине разработки сети нет; инструкция и скрипты в `ops/lan-access.md`).
- **A2** — внешних зависимостей (CDN, шрифтов) нет, но прямой тест «выключить интернет»
  не проводился.
- **K3** — редактируемых шаблонов бланков нет: печатные формы формируются программно,
  меняются реквизиты и логотип.

## Документация

- [Инструкция администратора](docs/admin-guide.md)
- [Инструкция заявителя](docs/applicant-guide.md)
- [Шаблоны и печатные формы](docs/documents.md)
- [Эксплуатационные условия](docs/operations.md)
- [Границы первой версии](docs/scope.md)
- [Доступ из локальной сети](ops/lan-access.md)
