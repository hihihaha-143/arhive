<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class DepartmentEmployeeSeeder extends Seeder
{
    /**
     * Отделы — реальные, со слов заказчика.
     */
    private const DEPARTMENTS = [
        'Отдел опеки и попечительства',
        'Отдел социальной политики',
        'Отдел по социальным выплатам',
    ];

    /**
     * Сотрудники пока демонстрационные: реальный список пришлют позже.
     */
    private const EMPLOYEES = [
        ['Иванов', 'Иван Иванович', 'Отдел опеки и попечительства'],
        ['Кузнецова', 'Ольга Андреевна', 'Отдел опеки и попечительства'],
        ['Петрова', 'Мария Сергеевна', 'Отдел социальной политики'],
        ['Смирнов', 'Дмитрий Олегович', 'Отдел социальной политики'],
        ['Сидоров', 'Алексей Петрович', 'Отдел по социальным выплатам'],
    ];

    public function run(): void
    {
        foreach (self::DEPARTMENTS as $index => $name) {
            Department::updateOrCreate(
                ['name' => $name],
                ['sort_order' => $index, 'is_active' => true],
            );
        }

        foreach (self::EMPLOYEES as [$lastname, $firstname, $department]) {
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
