<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Всё демонстрационное наполнение разом: заявки, коробки.
 * По мере разработки сюда добавляются новые сидеры (дела, выдачи, акты).
 *
 * Запуск:  php artisan db:seed --class=DemoSeeder
 * Сброс:   php artisan migrate:fresh --seed   (только справочники, без «рыбы»)
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DemoRequestSeeder::class,
            DemoBoxSeeder::class,
            DemoCaseSeeder::class,
            DemoLoanSeeder::class,
        ]);
    }
}
