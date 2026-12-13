<?php

namespace Database\Seeders;

use App\Models\Box;
use App\Models\Shelf;
use Illuminate\Database\Seeder;

/**
 * Демонстрационные коробки: 2–3 на полку, плюс «на полу» и выведенные из использования.
 * Идемпотентен: повторный запуск не создаёт дублей (учитывает soft-deleted).
 */
class DemoBoxSeeder extends Seeder
{
    private const CAPACITIES = [1000, 1000, 1000, 800, 1200];

    public function run(): void
    {
        $index = 0;

        foreach (Shelf::query()->orderBy('rack_id')->orderBy('level')->get() as $shelf) {
            // На средней полке три коробки, на остальных две.
            $count = $shelf->level === 2 ? 3 : 2;

            for ($position = 1; $position <= $count; $position++) {
                $code = sprintf('%s-%02d', $shelf->code, $position);

                Box::updateOrCreate(
                    ['code' => $code],
                    [
                        'shelf_id' => $shelf->id,
                        'position' => $position,
                        'capacity_pages' => self::CAPACITIES[$index % count(self::CAPACITIES)],
                        'status' => 'in_use',
                        'floor_note' => null,
                        'deleted_at' => null,
                    ],
                );

                $index++;
            }
        }

        foreach ([
            ['X-F01', 'У стены слева от стеллажа A'],
            ['X-F02', 'Подоконник, левый край'],
            ['X-F03', 'У входа, на полу'],
        ] as [$code, $note]) {
            Box::updateOrCreate(
                ['code' => $code],
                [
                    'shelf_id' => null,
                    'position' => 0,
                    'capacity_pages' => 1000,
                    'status' => 'on_floor',
                    'floor_note' => $note,
                    'deleted_at' => null,
                ],
            );
        }

        // Выведенная из использования: ищем с учётом soft delete, чтобы не плодить дубли.
        $removed = Box::withTrashed()->updateOrCreate(
            ['code' => 'A-01-OLD'],
            [
                'shelf_id' => null,
                'position' => 0,
                'capacity_pages' => 1000,
                'status' => 'removed',
                'note' => 'Выведена из использования, содержимое перенесено',
            ],
        );

        if (! $removed->trashed()) {
            $removed->delete();
        }

        $this->command->info(sprintf(
            'Коробок в работе: %d; на полу: %d; выведено: %d',
            Box::count(),
            Box::where('status', 'on_floor')->count(),
            Box::onlyTrashed()->count(),
        ));
    }
}
