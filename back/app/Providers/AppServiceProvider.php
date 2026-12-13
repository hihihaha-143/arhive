<?php

namespace App\Providers;

use App\Models\AuthLog;
use App\Models\Box;
use App\Models\Department;
use App\Models\Rack;
use App\Models\Shelf;
use App\Models\StoragePeriod;
use App\Models\User;
use App\Support\Dictionaries;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Одна роль — администратор архива (ТЗ §1). spatie/permission не используется.
        Gate::define('admin', fn (User $user): bool => (bool) $user->is_admin);

        // Кэш справочников сбрасывается при любом изменении (ТЗ §6).
        foreach ([Rack::class, Shelf::class, Box::class, Department::class, StoragePeriod::class] as $model) {
            $model::saved(fn () => Dictionaries::forget());
            $model::deleted(fn () => Dictionaries::forget());
        }

        // Журнал входов (ТЗ §5): кто, когда, IP — без паролей и токенов.
        Event::listen(Login::class, fn (Login $event) => AuthLog::create([
            'user_id' => $event->user?->getAuthIdentifier(),
            'login' => $event->user?->login,
            'event' => 'success',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]));

        Event::listen(Failed::class, fn (Failed $event) => AuthLog::create([
            'user_id' => $event->user?->getAuthIdentifier(),
            'login' => $event->credentials['login'] ?? null,
            'event' => 'failed',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]));

        Event::listen(Logout::class, fn (Logout $event) => AuthLog::create([
            'user_id' => $event->user?->getAuthIdentifier(),
            'login' => $event->user?->login,
            'event' => 'logout',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]));
    }
}
