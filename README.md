# arhive

База: Laravel + SQLite в `back/`, React + SCSS в `front/`.

## Запуск

```bash
./dev.sh
```

Открыть http://localhost:5173

## Проверки

- главная: http://localhost:5173
- вторая страница: http://localhost:5173/second
- API: http://localhost:5173/api/ping → {"ok":true}
- тесты фронта: `cd front && npm test`

## Регистрация (если нужна)

```bash
cd back
bash ../add-auth.sh
```

После этого работают `/api/register`, `/api/login`, `/api/me`, `/api/logout`.
Демо-пользователь: demo@example.com / password123
