<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Один аккаунт администратора (ТЗ §1). Пароль меняется в настройках.
        User::updateOrCreate(
            ['login' => 'admin'],
            [
                'name' => 'Администратор архива',
                'password' => 'arhive2026',
                'is_admin' => true,
                'is_active' => true,
            ],
        );
    }
}
