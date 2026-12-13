<?php

namespace App\Providers;

use App\Http\Controllers\PublicRequestController;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Страница входа — она же точка входа заявителя (кнопка «Оставить заявку»).
        Fortify::loginView(fn () => app(PublicRequestController::class)->home());

        // Вход только по логину, только для активного пользователя.
        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::where('login', (string) $request->input('login'))->first();

            if (! $user || ! $user->is_active) {
                return null;
            }

            return Hash::check((string) $request->input('password'), $user->password) ? $user : null;
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::lower((string) $request->input('login')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });
    }
}
