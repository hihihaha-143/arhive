<?php

namespace Database\Seeders;

use App\Models\ArchiveRequest;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\Seeder;

/**
 * Демонстрационные заявки: чтобы список и дашборд не выглядели пустыми.
 * Идемпотентен: повторный запуск не создаёт дублей.
 * Сброс: php artisan migrate:fresh --seed
 */
class DemoRequestSeeder extends Seeder
{
    private const BASES = [
        ['Иванов Иван Иванович', '12-3', 'Уточнение стажа для пенсии', 'new', 0],
        ['Кузнецова Ольга Андреевна', '7-15', 'Для оформления опеки', 'new', 1],
        ['Петрова Мария Сергеевна', '31-2', 'Копия решения комиссии', 'in_progress', 3],
        ['Смирнов Дмитрий Олегович', '4-8', 'Сверка данных по выплатам', 'found', 5],
        ['Сидоров Алексей Петрович', '19-1', 'Запрос прокуратуры', 'ready', 7],
        ['Иванов Иван Иванович', '22-7', 'Для суда по опеке', 'ready', 8],
        ['Кузнецова Ольга Андреевна', '58-4', 'Проверка личного дела', 'issued', 10],
        ['Петрова Мария Сергеевна', '3-11', 'Копия приказа о приёме', 'issued', 12],
        ['Смирнов Дмитрий Олегович', '67-9', 'Дубликат справки', 'rejected', 14],
        ['Сидоров Алексей Петрович', '9-6', 'Уточнение периода работы', 'closed', 18],
        ['Иванов Иван Иванович', '44-1', 'Запрос суда', 'closed', 22],
        ['Петрова Мария Сергеевна', '15-12', 'Личное дело для награждения', 'new', 2],
    ];

    public function run(): void
    {
        $employees = Employee::all()->keyBy(fn (Employee $employee): string => $employee->fio);

        foreach (self::BASES as $index => [$fio, $caseNumber, $reason, $status, $daysAgo]) {
            $employee = $employees->get($fio);
            $createdAt = now()->subDays($daysAgo)->setTime(9 + ($index % 8), ($index * 7) % 60);
            $neededUntil = now()->addDays(14 - ($index % 10));

            $request = ArchiveRequest::updateOrCreate(
                [
                    'applicant_lastname' => $fio,
                    'case_number' => $caseNumber,
                ],
                [
                    'department_id' => $employee?->department_id,
                    'case_description' => 'Дело '.$caseNumber.', '.($employee?->fio ?? $fio),
                    'reason' => $reason,
                    'needed_until' => $neededUntil->toDateString(),
                    'status' => $status,
                    'admin_comment' => $status === 'rejected' ? 'Нет подтверждения полномочий' : null,
                    'ip_address' => '192.168.0.'.(20 + $index),
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                ],
            );

            // Дата создания задаётся напрямую: она «размазана» по трём неделям.
            $request->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }

        $this->command->info('Демо-заявок в базе: '.ArchiveRequest::count());
    }
}
