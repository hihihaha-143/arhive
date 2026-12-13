<?php

namespace App\Console\Commands;

use App\Models\ArchiveCase;
use Illuminate\Console\Command;

class RecalcRetention extends Command
{
    protected $signature = 'cases:recalc-retention {--dry-run : только показать, что изменится}';

    protected $description = 'Пересчитывает destroy_after по archived_at + retention_years и выравнивает статусы';

    public function handle(): int
    {
        $changed = 0;
        $checked = 0;

        ArchiveCase::withTrashed()->chunkById(500, function ($cases) use (&$changed, &$checked): void {
            foreach ($cases as $case) {
                $checked++;

                $expected = $case->computeDestroyAfter();
                $expectedStatus = $case->is_permanent && $case->status === 'active'
                    ? 'archived_forever'
                    : $case->status;

                $actual = $case->destroy_after?->toDateString();

                if ($actual !== $expected || $expectedStatus !== $case->status) {
                    $changed++;

                    if (! $this->option('dry-run')) {
                        // Обновляем без события saving, чтобы не зациклить пересчёт.
                        ArchiveCase::withoutEvents(fn () => $case->forceFill([
                            'destroy_after' => $expected,
                            'status' => $expectedStatus,
                        ])->saveQuietly());
                    }
                }
            }
        });

        $this->info(sprintf('Проверено: %d, изменено: %d%s', $checked, $changed, $this->option('dry-run') ? ' (dry-run)' : ''));

        return self::SUCCESS;
    }
}
