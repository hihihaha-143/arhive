<?php

namespace Database\Seeders;

use App\Models\ArchiveCase;
use App\Models\Box;
use App\Models\StoragePeriod;
use Illuminate\Database\Seeder;

/**
 * Демонстрационные дела: ~50 номеров, часть многотомные.
 * Есть просроченные (destroy_after в прошлом), «постоянные», без места и на полу.
 * Идемпотентен: ключ — (case_number, volume_no).
 */
class DemoCaseSeeder extends Seeder
{
    private const SURNAMES = [
        'Иванов', 'Петров', 'Сидоров', 'Кузнецов', 'Смирнов', 'Попов', 'Васильев',
        'Соколов', 'Михайлов', 'Новиков', 'Фёдоров', 'Морозов', 'Волков', 'Алексеев',
        'Лебедев', 'Семёнов', 'Егоров', 'Павлов', 'Козлов', 'Степанов',
    ];

    private const NAMES = ['Иван', 'Пётр', 'Сергей', 'Алексей', 'Дмитрий', 'Николай', 'Андрей', 'Мария', 'Ольга', 'Анна'];

    private const PATRONYMICS = ['Иванович', 'Петрович', 'Сергеевич', 'Алексеевич', 'Дмитриевич', 'Андреевич', 'Ивановна', 'Петровна', 'Сергеевна', 'Алексеевна'];

    private const STREETS = ['Ленина', 'Советская', 'Гагарина', 'Мира', 'Пушкина', 'Кирова', 'Садовая', 'Заречная'];

    public function run(): void
    {
        mt_srand(20261213);

        $periods = StoragePeriod::where('is_permanent', false)->pluck('years')->all();
        $boxes = Box::where('status', 'in_use')->pluck('id')->all();
        $adminId = \App\Models\User::where('is_admin', true)->value('id');

        $total = 0;

        for ($number = 1; $number <= 50; $number++) {
            $caseNumber = sprintf('%d-%d', 1 + ($number % 40), 1 + ($number % 7));
            $volumes = match (true) {
                $number % 11 === 0 => 3,
                $number % 5 === 0 => 2,
                default => 1,
            };

            $surname = self::SURNAMES[$number % count(self::SURNAMES)];
            $name = self::NAMES[$number % count(self::NAMES)];
            $patronymic = self::PATRONYMICS[$number % count(self::PATRONYMICS)];
            $fio = "{$surname} {$name} {$patronymic}";

            $isPermanent = $number % 9 === 0;
            $years = $isPermanent ? null : ($periods[$number % count($periods)] ?? 5);
            $archivedAt = now()->subYears(1 + ($number % 14))->subDays(($number * 13) % 300);

            for ($volume = 1; $volume <= $volumes; $volume++) {
                $boxId = ($number % 10 === 0) ? null : $boxes[$number % max(count($boxes), 1)] ?? null;

                ArchiveCase::updateOrCreate(
                    ['case_number' => $caseNumber, 'volume_no' => $volume],
                    [
                        'employee_fio' => $fio,
                        'employee_address' => sprintf(
                            'ул. %s, д. %d, кв. %d',
                            self::STREETS[$number % count(self::STREETS)],
                            1 + (($number * 7) % 60),
                            1 + (($number * 3) % 90),
                        ),
                        'employee_birth_date' => now()->subYears(25 + ($number % 40))->subDays($number)->toDateString(),
                        'employee_position' => $number % 4 === 0 ? 'Специалист' : 'Ведущий специалист',
                        'box_id' => $boxId,
                        'archived_at' => $archivedAt->toDateString(),
                        'retention_years' => $years,
                        'retention_basis' => $isPermanent ? 'Перечень, п. 1.1 (постоянно)' : 'Перечень, п. '.(1 + ($number % 9)).'.'.(1 + ($number % 5)),
                        'is_permanent' => $isPermanent,
                        'pages_count' => 80 + (($number * 37 + $volume * 11) % 320),
                        'status' => 'active',
                        'notes' => $number % 17 === 0 ? 'Ветхие листы, требуется реставрация' : null,
                        'created_by' => $adminId,
                        'updated_by' => $adminId,
                    ],
                );

                $total++;
            }
        }

        $this->command->info(sprintf(
            'Дел (томов): %d; номеров: %d; просрочено: %d; постоянно: %d; без места: %d',
            $total,
            ArchiveCase::distinct('case_number')->count('case_number'),
            ArchiveCase::whereNotNull('destroy_after')->whereDate('destroy_after', '<=', now())->count(),
            ArchiveCase::where('is_permanent', true)->count(),
            ArchiveCase::whereNull('box_id')->count(),
        ));
    }
}
