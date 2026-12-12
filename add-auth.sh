#!/usr/bin/env bash
# Добавляет в Laravel-проект авторизацию по токенам (Sanctum).
# Запускать из папки back/:  bash ~/templates/base-back/auth.sh
set -u

if [ ! -f artisan ]; then
  echo "Запускай из папки back/: cd back && bash ~/templates/base-back/auth.sh"
  exit 1
fi

COMPOSER="$HOME/bin/composer.phar"

echo "1/6 ставлю sanctum"
php "$COMPOSER" require laravel/sanctum --no-interaction > /tmp/auth-sanctum.log 2>&1 || {
  echo "ОШИБКА установки sanctum. Лог: /tmp/auth-sanctum.log"; tail -10 /tmp/auth-sanctum.log; exit 1; }

php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider" > /tmp/auth-publish.log 2>&1

echo "2/6 добавляю HasApiTokens в модель User"
python3 - <<'PY'
p = "app/Models/User.php"
s = open(p).read()
if "HasApiTokens" not in s:
    s = s.replace(
        "use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;",
        "use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;\nuse Laravel\\Sanctum\\HasApiTokens;",
    )
    s = s.replace("class User extends Authenticatable\n{", "class User extends Authenticatable\n{\n    use HasApiTokens;")
    open(p, "w").write(s)
print("ok")
PY

echo "3/6 ресурс пользователя"
mkdir -p app/Http/Resources
cat > app/Http/Resources/UserResource.php <<'PHP'
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
PHP

echo "4/6 контроллер авторизации"
cat > app/Http/Controllers/AuthController.php <<'PHP'
<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        return response()->json([
            'token' => $user->createToken('spa')->plainTextToken,
            'user' => new UserResource($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Неверный email или пароль.'],
            ]);
        }

        return response()->json([
            'token' => $user->createToken('spa')->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => new UserResource($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }
}
PHP

echo "5/6 маршруты"
cat > routes/api.php <<'PHP'
<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => ['ok' => true]);

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});
PHP

echo "6/6 сид с демо-пользователем и миграции"
cat > database/seeders/DatabaseSeeder.php <<'PHP'
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Демо', 'password' => Hash::make('password123')],
        );
    }
}
PHP

php artisan migrate --force 2>&1 | tail -3
php artisan db:seed --force 2>&1 | tail -2

echo
echo "Готово. Проверить:"
echo "  curl -s http://127.0.0.1:8000/api/ping"
echo "  вход: demo@example.com / password123"
