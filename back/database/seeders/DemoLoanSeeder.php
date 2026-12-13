<?php

namespace Database\Seeders;

use App\Models\ArchiveCase;
use App\Models\CaseLoan;
use Illuminate\Database\Seeder;

/**
 * Демонстрационные выдачи: одна открытая, одна просроченная, одна закрытая.
 * Идемпотентен: повторный запуск не создаёт новых записей.
 */
class DemoLoanSeeder extends Seeder
{
    public function run(): void
    {
        $cases = ArchiveCase::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->limit(3)
            ->get();

        if ($cases->count() < 3) {
            $this->command->warn('Для демо-выдач нужно минимум 3 активных дела — пропускаю.');

            return;
        }

        [$open, $overdue, $closed] = $cases;

        $this->loan($open, [
            'issued_to' => 'Петрова Мария Сергеевна',
            'issued_department' => 'Отдел кадров',
            'issued_at' => now()->subDays(3)->toDateString(),
            'due_at' => now()->addDays(5)->toDateString(),
        ]);

        $this->loan($overdue, [
            'issued_to' => 'Смирнов Дмитрий Олегович',
            'issued_department' => 'Отдел социальной политики',
            'issued_at' => now()->subDays(20)->toDateString(),
            'due_at' => now()->subDays(5)->toDateString(),
        ]);

        $returned = $this->loan($closed, [
            'issued_to' => 'Сидоров Алексей Петрович',
            'issued_department' => 'Отдел по социальным выплатам',
            'issued_at' => now()->subDays(30)->toDateString(),
            'due_at' => now()->subDays(16)->toDateString(),
            'returned_at' => now()->subDays(18)->toDateString(),
        ]);

        if ($returned->returned_at !== null) {
            $closed->update(['status' => 'active']);
        }

        $this->command->info(sprintf(
            'Выдач: открытых %d, просроченных %d',
            CaseLoan::open()->count(),
            CaseLoan::overdue()->count(),
        ));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function loan(ArchiveCase $case, array $attributes): CaseLoan
    {
        $loan = CaseLoan::query()
            ->where('case_id', $case->id)
            ->where('note', 'демо')
            ->first();

        if ($loan) {
            return $loan;
        }

        $loan = CaseLoan::create([
            'case_id' => $case->id,
            'issued_to' => $attributes['issued_to'],
            'issued_department' => $attributes['issued_department'],
            'issued_at' => $attributes['issued_at'],
            'due_at' => $attributes['due_at'],
            'returned_at' => $attributes['returned_at'] ?? null,
            'issued_by' => \App\Models\User::where('is_admin', true)->value('id'),
            'note' => 'демо',
        ]);

        if ($loan->returned_at === null) {
            $case->update(['status' => 'issued']);
        }

        return $loan;
    }
}
