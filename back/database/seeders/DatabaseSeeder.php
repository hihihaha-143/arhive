<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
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

        // Временные справочники для проверки каркаса: в п.2 заменяются реальными.
        $departments = [
            'Администрация',
            'Отдел кадров',
            'Бухгалтерия',
            'Юридический отдел',
        ];

        foreach ($departments as $index => $name) {
            Department::updateOrCreate(
                ['name' => $name],
                ['sort_order' => $index, 'is_active' => true],
            );
        }

        $employees = [
            ['Иванов', 'Иван Иванович', 'Администрация'],
            ['Петрова', 'Мария Сергеевна', 'Отдел кадров'],
            ['Сидоров', 'Алексей Петрович', 'Бухгалтерия'],
            ['Кузнецова', 'Ольга Андреевна', 'Юридический отдел'],
            ['Смирнов', 'Дмитрий Олегович', 'Отдел кадров'],
        ];

        foreach ($employees as [$lastname, $firstname, $department]) {
            Employee::updateOrCreate(
                ['lastname' => $lastname, 'firstname' => $firstname],
                [
                    'department_id' => Department::where('name', $department)->value('id'),
                    'is_active' => true,
                ],
            );
        }
    }
}
