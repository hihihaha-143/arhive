<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DestructionExporter;
use App\Http\Controllers\Controller;
use App\Models\ArchiveCase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DestructionController extends Controller
{
    /**
     * Список «К уничтожению» формируется в конце года: в него попадают дела,
     * у которых срок истёк в выбранном году (destroy_after <= 31.12 года).
     */
    public function index(Request $request): Response
    {
        $year = (int) $request->input('year', now()->year);
        $cases = $this->casesForYear($year);

        $groups = $cases
            ->groupBy('case_number')
            ->map(fn ($volumes, $caseNumber) => $this->group($caseNumber, $volumes, $year))
            ->sortBy('case_number')
            ->values();

        return Inertia::render('Admin/Destruction/Index', [
            'year' => $year,
            'years' => $this->availableYears(),
            'groups' => $groups,
            'stats' => [
                'groups' => $groups->count(),
                'volumes' => $cases->count(),
                'ready' => $groups->where('can_destroy', true)->count(),
                'pages' => $cases->sum('pages_count'),
            ],
        ]);
    }

    public function export(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $exporter = new DestructionExporter($this->casesForYear($year), $year);

        return match ($request->string('format')->toString()) {
            'docx' => $exporter->docx(),
            'pdf' => $exporter->pdf(),
            default => $exporter->xlsx(),
        };
    }

    /**
     * @return \Illuminate\Support\Collection<int, ArchiveCase>
     */
    private function casesForYear(int $year)
    {
        $endOfYear = Carbon::create($year, 12, 31)->endOfDay();

        // Сначала находим номера дел, у которых хоть один том истёк в этом году,
        // затем берём ВСЕ тома этих дел — иначе не проверить полноту комплекта.
        $numbers = ArchiveCase::query()
            ->where('is_permanent', false)
            ->whereNotNull('destroy_after')
            ->where('status', '!=', 'destroyed')
            ->whereDate('destroy_after', '<=', $endOfYear->toDateString())
            ->distinct()
            ->pluck('case_number');

        return ArchiveCase::query()
            ->with('box')
            ->whereIn('case_number', $numbers)
            ->where('status', '!=', 'destroyed')
            ->orderBy('case_number')
            ->orderBy('volume_no')
            ->get();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ArchiveCase>  $volumes
     * @return array<string, mixed>
     */
    private function group(string $caseNumber, $volumes, int $year): array
    {
        $endOfYear = Carbon::create($year, 12, 31)->endOfDay();

        $blockers = [];

        foreach ($volumes as $volume) {
            if ($volume->status === 'issued') {
                $blockers[] = 'том '.$volume->volume_no.' выдан';
            }

            if ($volume->destroy_after && $volume->destroy_after->gt($endOfYear)) {
                $blockers[] = 'том '.$volume->volume_no.' — срок до '.$volume->destroy_after->format('d.m.Y');
            }
        }

        return [
            'case_number' => $caseNumber,
            'employee_fio' => $volumes->first()->employee_fio,
            'destroy_after' => $volumes->max(fn (ArchiveCase $case) => $case->destroy_after?->toDateString()),
            'days_overdue' => $volumes->max(fn (ArchiveCase $case) => $case->destroy_after?->isPast()
                ? (int) $case->destroy_after->diffInDays(now())
                : 0),
            'pages' => $volumes->sum('pages_count'),
            'can_destroy' => $blockers === [],
            'blockers' => $blockers,
            'volumes' => $volumes->map(fn (ArchiveCase $case): array => [
                'id' => $case->id,
                'volume_no' => $case->volume_no,
                'display_number' => $case->display_number,
                'place' => $case->box?->code ?? 'без места',
                'archived_at' => $case->archived_at?->format('d.m.Y'),
                'retention_years' => $case->retention_years,
                'destroy_after' => $case->destroy_after?->format('d.m.Y'),
                'status' => $case->status,
                'status_label' => $case->status_label,
            ])->values(),
        ];
    }

    /**
     * @return array<int, int>
     */
    private function availableYears(): array
    {
        $years = ArchiveCase::query()
            ->whereNotNull('destroy_after')
            ->where('is_permanent', false)
            ->pluck('destroy_after')
            ->map(fn ($date): int => (int) substr((string) $date, 0, 4))
            ->unique()
            ->push((int) now()->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        return $years->all();
    }
}
