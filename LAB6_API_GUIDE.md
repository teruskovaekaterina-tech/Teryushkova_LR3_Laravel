# Лабораторная работа №6 — Laravel REST API

Основа: ветка \`lab5\`. Основная сущность — нобелевский лауреат (\`Laureate\`), вспомогательная — комментарий (\`Comment\`). OAuth2 обеспечивает **Laravel Passport** с персональными Bearer-токенами.

## Первоначальная настройка в Windows PowerShell

Работайте в корне проекта после переключения на ветку \`lab6\`.

\`\`\`powershell
git fetch origin
git switch -c lab6 --track origin/lab6
composer install
php artisan migrate
php artisan passport:keys
php artisan passport:client --personal --provider=users --name="Postman Laboratory 6"
php artisan serve
\`\`\`

Если локальная ветка \`lab6\` уже существует, используйте \`git switch lab6\` и \`git pull --ff-only\`.

**Не запускайте** \`migrate:fresh\` — это удалит существующие данные.
Приватные ключи OAuth2 создаются только локально и не добавляются в Git.
Только один раз создайте клиент Passport (повторно запускать команду при каждом старте не требуется).
\`composer.lock\` должен быть синхронизирован GitHub Actions до выполнения \`composer install\`.

## Получение токена

1. Войдите через обычный веб-интерфейс.
2. Откройте **REST API / OAuth2** в меню или собственном профиле.
3. Создайте токен, скопируйте его сразу (после обновления страницы значение не повторяется).
4. В Postman укажите **Authorization → Bearer Token**, вставьте токен. Для запросов с JSON установите заголовки \`Accept: application/json\` и \`Content-Type: application/json\`.
5. Для отзыва токена нажмите **Отозвать** на странице профиля.

## REST API

Все маршруты доступны по \`http://127.0.0.1:8000/api\` и требуют Passport Bearer token.

| HTTP | Путь | Назначение |
|---|---|---|
| GET | /api/laureates | Все активные лауреаты |
| GET | /api/laureates/{id} | Один лауреат |
| POST | /api/laureates | Создать лауреата от имени владельца токена |
| PUT | /api/laureates/{id} | Изменить лауреата (владелец или админ) |
| GET | /api/comments | Список комментариев с данными лауреатов |
| GET | /api/comments/{id} | Один комментарий с данными лауреата |
| POST | /api/comments | Добавить комментарий |
| PUT | /api/comments/{id} | Изменить текст комментария (автор или админ) |

### Пример POST /api/laureates

\`\`\`json
{
  "name": "Тестовый писатель",
  "birth_date": "1960-05-21",
  "citizenship": "Россия",
  "award_year": 2018,
  "works": ["Первый роман", "Второй роман"]
}
\`\`\`

PUT можно отправить с теми же полями или с отдельными изменёнными полями. Изменять \`user_id\` через API нельзя.

### Пример POST /api/comments

\`\`\`json
{
  "laureate_id": 1,
  "body": "Очень интересный писатель!"
}
\`\`\`

### Пример PUT /api/comments/1

\`\`\`json
{"body": "Исправленный комментарий"}
\`\`\`

Ответы обёрнуты в \`data\` благодаря Laravel API Resources. \`LaureateResource\` содержит \`is_friend\`: является ли владелец лауреата другом владельца Bearer-токена. \`CommentResource\` содержит \`is_friend\` для автора комментария, а также вложенное поле \`laureate\` — подробные данные основного объекта (включая его \`is_friend\`).

Коды: 200 — успешно, 201 — создано, 401 — отсутствует токен, 403 — нет прав, 404 — не найдено, 422 — ошибка валидации.

## Что показывать на защите

- \`composer.json\`: установлен пакет \`laravel/passport\`.
- \`app/Models/User.php\`: \`HasApiTokens\` и интерфейс \`OAuthenticatable\`.
- \`config/auth.php\`: отдельный guard \`api\` с драйвером \`passport\`.
- \`routes/api.php\`: 8 маршрутов GET/POST/PUT под \`auth:api\`.
- \`app/Http/Resources/\`: \`LaureateResource\`, \`CommentResource\`, вложенный \`laureate\`, \`is_friend\`.
- \`app/Http/Controllers/Api/\`: операции с моделями, проверка прав, возвращение JSON.
- \`app/Http/Middleware/LoadApiFriendIds.php\`: ID друзей владельца токена.
- \`app/Http/Controllers/ApiTokenController.php\`: выпуск и отзыв OAuth2-токенов.
- \`resources/views/profile/api.blade.php\`: управление токенами через веб.
- Таблицы \`oauth_clients\`, \`oauth_access_tokens\` в SQLite; секреты не показывать преподавателю публично.
- Проверить одновременно веб-сайт и API, затем \`php artisan test\`.

Import Postman collection from \`docs/LR6_Postman_collection.json\`, fill collection variable \`token\` with your own token.
