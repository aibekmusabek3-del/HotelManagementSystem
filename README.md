# Hotel Management System

Информационная система одной гостиницы на 100 номеров. Интерфейс на русском, API и схема MySQL на английском. Валюта KZT. Реализация подготовлена по `Hotel_Management_System_10_Etaps.docx` (10 этапов, 57 основных работ, дополнительные примеры и контрольные точки).

**Статус на 02.12.2026:** на Windows/Docker ранее подтверждены 15 тестов Pest (73 assertions), конкурентная бронь [201, 422], 5 Healthy контейнеров, CSV/XLSX, k6 (1844 запроса, p95 170,95 мс, 0 ошибок), HTTPS и восстановление из резервной копии. Данный архив содержит последующие правки и 12 дополнительных тестов; полный повторный запуск ещё не выполнен. Не использовать для реальных персональных данных и платежей до окончательной приёмки. Подробности в `ACCEPTANCE.md`, `PROGRESS.md` и `ASSUMPTIONS.md`.

## Быстрый запуск через Docker Desktop (Windows)

Требуются Docker Desktop с Compose v2+, интернет для первого скачивания образов и зависимостей, около 4–6 ГБ свободной оперативной памяти для Docker и достаточное место на диске. Распакуйте архив, откройте PowerShell **в корне HotelManagementSystem**. Проект независим от ранее созданных контейнеров и томов других проектов.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\init.ps1
docker compose config --quiet
docker compose up -d --build --wait
docker compose exec -T backend php artisan db:seed --force
curl.exe -i http://localhost:8080/api/v1/health
```

`init.ps1` создаёт `.env` с уникальными случайными секретами; он отказывается перезаписывать существующий файл. Если `.env` уже создан, пропустите первую команду. Миграции выполняет backend перед запуском PHP-FPM. Повторный `db:seed` не создаёт заново номера и брони. В `APP_ENV=production` демонстрационный сидер запрещён.

Откройте `http://localhost:8080`. Главная страница показывает ответ API и состояние MySQL. Вход и регистрация работают через Sanctum cookie/session, на одном origin. Не смешивайте `localhost` и `127.0.0.1`. Порт 8080 может быть занят другим проектом: остановите его или измените `HTTP_PORT`, `APP_URL`, `SANCTUM_STATEFUL_DOMAINS`, `CORS_ORIGINS` в `.env` согласованно.

### Демо-аккаунты

Все семь аккаунтов используют **случайный пароль**, созданный `init.ps1`/`init.sh`. Секрет хранится исключительно в локальном `.env`, а не в README или Git. Для просмотра пароля в PowerShell:

```powershell
(Get-Content .env | Where-Object { $_ -like 'DEMO_PASSWORD=*' }) -replace '^DEMO_PASSWORD=', ''
```

| Роль | Email | Пароль |
|---|---|---|
| Супер-администратор | super_admin@hotel.test | DEMO_PASSWORD |
| Администратор | admin@hotel.test | DEMO_PASSWORD |
| Менеджер | manager@hotel.test | DEMO_PASSWORD |
| Ресепшен | receptionist@hotel.test | DEMO_PASSWORD |
| Уборка | housekeeping@hotel.test | DEMO_PASSWORD |
| Бухгалтер | accountant@hotel.test | DEMO_PASSWORD |
| Гость | guest@hotel.test | DEMO_PASSWORD |

Сидер создаёт 5 этажей, 3 категории, 100 номеров, 2 карточки гостей, 2 брони, оплату, дополнительную услугу и задачу уборки. Для проверки заселения используйте подтверждённую бронь на номер 101, для ремонта и уборки используйте свободные номера. Все данные вымышленные.

## Локальный запуск без Docker

Установите PHP 8.4 с расширениями PDO MySQL, curl, mbstring, DOM/XML/XMLWriter, fileinfo, openssl, zip, bcmath; Composer 2, Node.js 22, MySQL 8.0.18+. Создайте отдельные базы `hotel_management` и `hotel_management_test` и пользователя `hotel_app` командой `mysql -u root -p < scripts/mysql-local.sql` (Bash). В PowerShell используйте `Get-Content scripts/mysql-local.sql | mysql -u root -p` или выполните SQL через MySQL-клиент. Сохраните сгенерированный MySQL пароль в `backend/.env`. Для создания защитных триггеров при включённом binlog администратор MySQL должен разрешить `SET GLOBAL log_bin_trust_function_creators=1` или использовать отдельную привилегированную учётную запись для миграций.

```bash
cd backend
cp .env.example .env
# Внесите DB_PASSWORD, DEMO_PASSWORD (случайный, минимум 12 символов), PAYMENT_WEBHOOK_SECRET.
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=localhost --port=8000
```

В отдельном терминале:

```bash
cd backend
php artisan queue:work --tries=3 --timeout=90
```

В третьем терминале:

```bash
cd frontend
npm install
npm run dev
```

Откройте `http://localhost:5173`. Vite проксирует `/api` и `/sanctum` на `http://localhost:8000`. В PowerShell вместо `cp` допустимо `Copy-Item`. Для cookie-потока сначала вызывается `/sanctum/csrf-cookie`, затем `/api/v1/login` или `/api/v1/register`, заголовки XSRF отправляет Axios. Токены не записываются в localStorage.

## Сценарии проверки

- Инфраструктура: главная страница, `GET /api/v1/health` возвращает `success: true`, `application: Hotel Management System`, `database: ok` при доступной MySQL; HTTP 503 иначе.
- Доступ: гость регистрируется только с ролью guest. Сотрудников создаёт admin/super_admin через раздел «Пользователи». Проверяется активность аккаунта, разрешения и принадлежность сущности. Вход ограничен по частоте.
- Номерной фонд: разделы «Этажи», «Категории», «Номерной фонд», фильтры и поиск. Ручное переключение разрешено только между допустимыми состояниями; занятость, уборка и ремонт управляются сервисом RoomState.
- Гости: карточки, контакты, архив, история фактических проживаний. Документы и заметки отдельно защищены permissions.
- Брони: создание, подтверждение, отмена, неявка, календарь. Гость видит только свои брони, в календаре видна обезличенная занятость.
- Проживание: заселение только подтверждённой брони в готовый номер в её период, выселение после оплаты. После выезда создаётся задача уборки.
- Финансы: счёт, услуги, платежи, частичная оплата, возвраты, печать; HMAC callback для локального договора провайдера, не реальный платёжный шлюз.
- Уборка: назначение задач, начало и завершение, фильтры, отдельные права. Ремонт блокирует номер. Закрытие последней задачи восстанавливает статус только при отсутствии проживания и ограничений.
- Аналитика: отчёты с фильтрами, KPI, график загрузки, таблицы, CSV/XLSX, фоновые задачи. Финансовые значения доступны admin/manager/accountant/super_admin.

## Правила бронирования и денег

- Интервал брони `[check_in, check_out)`: день выезда не блокирует новую бронь. `pending`, `confirmed`, `checked_in` блокируют соответствующие даты. Текущий статус `occupied` или `cleaning` не блокирует будущий период; `maintenance` и `out_of_service` исключают комнату. Для заселения нужен фактически готовый номер `available`.
- Перед проверкой пересечений выполняется `SELECT FOR UPDATE` строки номера в MySQL внутри транзакции. Повторная проверка пересечения также использует блокирующее чтение. Все новые брони проходят один сервис.
- Цена ночи сохраняется в брони при создании. Сумма проживания = количество ночей × сохранённая цена. Начисление услуги хранит цену на момент операции. Денежные столбцы `DECIMAL(12,2)`, сервер вычисляет с целыми тиынами, возвращает десятичные строки; frontend форматирует через Intl и BigInt, не вычисляет суммы.
- Баланс = стоимость проживания + начисленные услуги − (сумма проведённых оплат − сумма возвратов). `pending`, `failed` не учитываются в оплаченной сумме. Полный и частичный возврат уменьшают оплаченный остаток. Возврат после выселения может образовать долг, который сохраняется в отчётах.
- Платёж с `Idempotency-Key` повторно возвращает исходную запись. Повторный callback того же конечного статуса не изменяет историю. Подпись `X-Signature` = hex HMAC-SHA256 от необработанного JSON тела с `PAYMENT_WEBHOOK_SECRET`. Режим pending для карты/перевода позволяет проверить подписанный callback `POST /api/v1/payments/webhook` с `payment_id` и `status: paid|failed`. Реальная интеграция с банком отсутствует по заданию.
- Все смены статусов брони и номера и финансовые операции регистрируются append-only в `histories`. Модель запрещает изменения и удаление, MySQL-триггеры защищают от обычных UPDATE/DELETE. Администратор самой БД с DDL-правами остаётся доверенным.

## Формулы аналитики

Период `[from,to)` в часовом поясе Asia/Almaty. Проданные номеро-ночи: пересечение подтверждённых, заселённых и завершённых броней с выбранным периодом. Выручка за номера: сумма сохранённых цен ночи по этим номеро-ночам, без дополнительных услуг и независимо от момента оплаты. Доступные номеро-ночи: количество номеров, не имеющих текущего статуса `out_of_service`, × количество дней периода. Это оценка по текущему составу фонда, не исторический календарь вывода из эксплуатации. Средняя длительность: проданные номеро-ночи в периоде / количество учитываемых броней. Загрузка: проданные / доступные номеро-ночи × 100%. ADR: выручка за номера / проданные номеро-ночи. RevPAR: выручка за номера / доступные номеро-ночи. Задолженность: сумма положительных остатков по учитываемым броням; учитывается весь счёт каждой брони. Отмены: отменённые брони, пересекающие период. Показатели уборки: задачи, созданные в периоде, по статусам. Нулевой знаменатель даёт 0.00. Десятичные показатели округляются до сотых целочисленным вычислением. Финансовые итоги сверяются в `HotelTest.php`.

## API

Префикс `/api/v1`. Основные ресурсы: `/health`, `/login`, `/register`, `/logout`, `/me`, `/users`, `/roles`, `/floors`, `/room-types`, `/rooms`, `/guests`, `/guests/{id}/history`, `/bookings`, `/calendar`, `/bookings/{id}/status`, `/bookings/{id}/check-in`, `/bookings/{id}/check-out`, `/bookings/{id}/invoice`, `/bookings/{id}/payments`, `/bookings/{id}/services`, `/bookings/{id}/payments/{payment}/refund`, `/services`, `/tasks`, `/tasks/{id}/assign`, `/tasks/{id}/status`, `/assignees`, `/reports`, `/reports/export`, `/reports/exports`, `/reports/exports/{id}/download`. Полный список: `php artisan route:list --path=api/v1`.

## Тесты и приёмка

Для обновлённой версии на уже работающем Windows-проекте используйте `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\verify-audit.ps1`. Скрипт пересобирает backend/frontend, перезапускает сервисы без удаления томов, проверяет health и выполняет весь набор Pest в `hotel_management_test`. 02.12.2026 на фактическом Docker получено 27 passed, 472 assertions, 53.38 с, exit 0. Не запускайте этот скрипт для production.

В PowerShell запустите `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\acceptance.ps1`. Скрипт выполняет сборку, старт, демо-сидирование, healthcheck, миграции **только изолированной тестовой базы**, Pest и конкурентные запросы. Данные основной базы не сбрасываются. Если база создавалась до скрипта mysql-init.sh, тестовую схему и права нужно добавить отдельно. Никогда не запускайте `migrate:fresh` для основной базы.

Отдельные команды:

```powershell
docker compose exec -T -e APP_ENV=testing -e DB_DATABASE=hotel_management_test backend php artisan migrate:fresh --seed --force
docker compose exec -T -e APP_ENV=testing -e DB_DATABASE=hotel_management_test backend php artisan test
python scripts/concurrency.py --confirm-dev
```

`concurrency.py` запускает два параллельных HTTP-запроса с разными cookie-сессиями к одному MySQL-backed API, ожидает HTTP 201 и 422, затем подтверждает ровно одну активную бронь и отменяет её. Не запускать в production. Для k6 установите k6 на компьютер, передайте `DEMO_PASSWORD` через переменную окружения и выполните `k6 run scripts/load.js`. Сценарий выполняет чтение номеров, гостей и броней через аутентифицированную сессию. Предельная нагрузка по умолчанию 20 VU, p95 <1000 мс, ошибки <1%; фактические результаты необходимо измерить на целевой машине.

## Production и HTTPS

Подготовьте DNS, собственный домен, сертификат и приватный ключ `certs/fullchain.pem`, `certs/privkey.pem` (не коммитить), замените APP_URL, SANCTUM_STATEFUL_DOMAINS, CORS_ORIGINS, SESSION_SECURE_COOKIE=true, APP_ENV=production, MAIL_MAILER=smtp и параметры SMTP в `.env`. `docker-compose.production.yml` включает TLS на 443, APP_DEBUG=false, сборку без dev-зависимостей и secure cookies. Не переносите dev-пароли и dev-тома в production.

```bash
docker compose -f docker-compose.yml -f docker-compose.production.yml up -d --build --wait
docker compose -f docker-compose.yml -f docker-compose.production.yml exec backend php artisan hotel:admin admin@example.org Administrator
```

Команда запрашивает пароль интерактивно. Не выполняет демо-сидирование. В режиме production backend кэширует конфигурацию и маршруты. Перед реальной эксплуатацией выполните аудит полномочий, уязвимостей зависимостей, PII, журналов, восстановления, SMTP и сертификатов. TLS-файл в проект не вложен намеренно. Lockfiles отсутствуют в присланном снимке: при сборке зависимости установлены в образах. Для воспроизводимого развёртывания извлеките `composer.lock` и `package-lock.json` из успешных установок и зафиксируйте их в Git.

## Резервное копирование

На Windows PowerShell 5.1 используйте `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\backup-verify.ps1` (реально проверено 02.12.2026). Для Git Bash, Linux/WSL также предусмотрены оригинальные Bash-скрипты. В согласованном окне обслуживания остановите входящий трафик и дождитесь очереди, затем остановите очередь перед согласованным бэкапом БД и файлов. База остаётся включённой, backend нужен для чтения файлов.

```bash
bash scripts/backup.sh
bash scripts/restore.sh backups/ИМЯ_ПАПКИ --verify
```

Первый скрипт создаёт MySQL dump, tar приватных файлов и SHA256. `--verify` проверяет хэши, восстанавливает данные в отдельной временной базе, проверяет таблицы rooms, bookings, histories, распаковывает файлы во временный каталог, затем удаляет временные данные. Для фактического восстановления в основную базу требуется `CONFIRM_RESTORE=yes bash scripts/restore.sh backups/ИМЯ_ПАПКИ --apply`. Эта операция заменяет действующие данные; предварительно сделайте резервную копию текущего состояния, ограничьте доступ к архиву. Продакшен-операции выполняйте с соответствующим Compose override (настройте `COMPOSE_FILE=docker-compose.yml:docker-compose.production.yml` в Bash). Не используйте `docker compose down -v`, если требуется сохранить БД.

## Структура

- `backend/`: Laravel, миграции этапов, модели, RBAC, policies, FormRequests, ресурсы, бизнес-сервисы, контроллеры, Jobs, сидеры, Pest.
- `frontend/`: React + TypeScript + Vite, Axios/CSRF, защищённые страницы, таблицы и формы, CSS.
- `scripts/`: инициализация секретов, тесты, нагрузка, проверка конкурентной брони, бэкап и восстановление.
- `nginx/`, `docker-compose*.yml`: PHP-FPM, MySQL, очередь, frontend, reverse proxy и TLS.
- `PROGRESS.md`: дословный чек-лист 57 основных работ. `ACCEPTANCE.md`: десять точек приёмки и статус. `evidence/`: фактический вывод доступных проверок.

## Результаты учебной приёмки 02.12.2026

- 27 Pest, 472 assertions; повторное конкурентное бронирование [201,422], PASS.
- k6: 20 VU, 1982 запроса, 32.69 RPS, p95 66.88 мс, 0 ошибок.
- ExportReport и SendBookingConfirmation выполнены реальным worker, уведомления через log.
- Повторный backup/restore PASS: 100 номеров, 4 брони, 112 записей истории, SHA256 и файлы.
- Отдельная локальная production-среда: 5 Healthy, HTTPS 200; HTTP 308 и кэш конфигурации/маршрутов ранее проверены.
- Подробности и непроверенные ограничения: PROGRESS.md, ACCEPTANCE.md, ASSUMPTIONS.md.
