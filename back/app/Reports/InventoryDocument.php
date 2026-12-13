<?php

namespace App\Reports;

use App\Models\ArchiveCase;

/**
 * Полная опись по архиву: стеллаж → полка → коробка → дело.
 */
class InventoryDocument
{
    public function title(): string
    {
        return 'Полная опись по архиву';
    }

    /**
     * @return array<int, string>
     */
    public function columns(): array
    {
        return [
            '№', 'Стеллаж', 'Полка', 'Коробка', 'Дело', 'Том', 'ФИО',
            'Дата архив.', 'Срок', 'Уничтожить после', 'Стр.', 'Основание срока',
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function rows(): array
    {
        $cases = ArchiveCase::query()
            ->with('box.shelf.rack')
            ->whereHas('box')
            ->get()
            ->sortBy(fn (ArchiveCase $case): string => sprintf(
                '%s-%02d-%s-%s-%04d',
                $case->box->shelf->rack?->sort_order ?? 99,
                $case->box->shelf->level ?? 99,
                $case->box->code,
                $case->case_number,
                $case->volume_no,
            ));

        return $cases->values()->map(fn (ArchiveCase $case, int $index): array => [
            $index + 1,
            $case->box->shelf->rack?->code,
            $case->box->shelf->code,
            $case->box->code,
            $case->case_number,
            $case->volume_no,
            $case->employee_fio,
            $case->archived_at?->format('d.m.Y'),
            $case->is_permanent ? 'постоянно' : $case->retention_years,
            $case->destroy_after?->format('d.m.Y'),
            $case->pages_count,
            $case->retention_basis,
        ])->all();
    }

    /**
     * @return array<int, string>
     */
    public function meta(): array
    {
        return ['записей: '.count($this->rows()), 'Дата: '.now()->format('d.m.Y')];
    }
}
