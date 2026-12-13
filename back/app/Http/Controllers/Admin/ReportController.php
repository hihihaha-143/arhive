<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DestructionExporter;
use App\Exports\DocumentBuilder;
use App\Http\Controllers\Controller;
use App\Models\ArchiveCase;
use App\Models\ArchiveRequest;
use App\Models\Box;
use App\Models\Export;
use App\Reports\InventoryDocument;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Reports/Index', [
            'boxes' => Box::query()
                ->with('shelf.rack')
                ->orderBy('code')
                ->get()
                ->map(fn (Box $box): array => [
                    'id' => $box->id,
                    'code' => $box->code,
                    'place' => $box->shelf
                        ? ($box->shelf->rack?->code.' / '.$box->shelf->code)
                        : 'на полу',
                ]),
            'years' => ArchiveCase::query()
                ->whereNotNull('destroy_after')
                ->where('is_permanent', false)
                ->pluck('destroy_after')
                ->map(fn ($date): int => (int) substr((string) $date, 0, 4))
                ->unique()
                ->sortDesc()
                ->values(),
            'exports' => Export::query()
                ->where('user_id', request()->user()?->id)
                ->latest('id')
                ->limit(10)
                ->get()
                ->map(fn (Export $export): array => [
                    'id' => $export->id,
                    'type' => $export->type,
                    'format' => $export->format,
                    'status' => $export->status,
                    'status_label' => $export->status_label,
                    'created_at' => $export->created_at?->format('d.m.Y H:i'),
                    'error' => $export->error,
                ]),
            'stats' => [
                'cases' => ArchiveCase::count(),
                'boxes' => Box::count(),
                'requests' => ArchiveRequest::count(),
            ],
        ]);
    }

    /**
     * I1 — полная опись по архиву: стеллаж → полка → коробка → дела.
     */
    public function inventory(Request $request, DocumentBuilder $builder)
    {
        $document = new InventoryDocument();

        return $this->render(
            $request,
            $builder,
            $document->title(),
            $document->columns(),
            $document->rows(),
            ['записей: '.count($document->rows())],
            'polnaya-opis',
        );
    }

    /**
     * I2 — опись коробки.
     */
    public function box(Request $request, DocumentBuilder $builder)
    {
        $box = Box::query()->with('shelf.rack')->findOrFail($request->integer('box_id'));

        $cases = $box->cases()
            ->orderBy('case_number')
            ->orderBy('volume_no')
            ->get();

        $rows = $cases->map(fn (ArchiveCase $case, int $index): array => [
            $index + 1,
            $case->case_number,
            $case->volume_no,
            $case->employee_fio,
            $case->archived_at?->format('d.m.Y'),
            $case->is_permanent ? 'постоянно' : $case->retention_years,
            $case->destroy_after?->format('d.m.Y'),
            $case->pages_count,
            $case->retention_basis,
        ])->all();

        $place = $box->shelf
            ? 'стеллаж '.$box->shelf->rack?->code.', полка '.$box->shelf->code
            : 'на полу'.($box->floor_note ? ': '.$box->floor_note : '');

        return $this->render($request, $builder, 'Опись коробки '.$box->code, [
            '№', 'Дело', 'Том', 'ФИО', 'Дата архив.', 'Срок', 'Уничтожить после', 'Стр.', 'Основание',
        ], $rows, [$place, 'дел: '.count($rows)], 'opis-korobki-'.$box->code);
    }

    /**
     * I3 — «К уничтожению» по годам (тот же документ, что и со страницы уничтожения).
     */
    public function destruction(Request $request)
    {
        $year = $request->integer('year', now()->year);
        $endOfYear = now()->setDate($year, 12, 31)->endOfDay();

        $cases = ArchiveCase::query()
            ->with('box')
            ->where('is_permanent', false)
            ->whereNotNull('destroy_after')
            ->where('status', '!=', 'destroyed')
            ->whereDate('destroy_after', '<=', $endOfYear->toDateString())
            ->orderBy('case_number')
            ->orderBy('volume_no')
            ->get();

        $exporter = new DestructionExporter($cases, $year);

        return match ($request->string('format')->toString()) {
            'docx' => $exporter->docx(),
            'pdf' => $exporter->pdf(),
            default => $exporter->xlsx(),
        };
    }

    /**
     * I4 — «Истекает в ближайшие N месяцев».
     */
    public function expiring(Request $request, DocumentBuilder $builder)
    {
        $months = max((int) $request->integer('months', 12), 1);
        $until = now()->addMonths($months);

        $cases = ArchiveCase::query()
            ->with('box')
            ->where('is_permanent', false)
            ->whereNotNull('destroy_after')
            ->where('status', '!=', 'destroyed')
            ->whereDate('destroy_after', '>=', now()->toDateString())
            ->whereDate('destroy_after', '<=', $until->toDateString())
            ->orderBy('destroy_after')
            ->get();

        $rows = $cases->map(fn (ArchiveCase $case, int $index): array => [
            $index + 1,
            $case->case_number,
            $case->volume_no,
            $case->employee_fio,
            $case->box?->code ?? 'без места',
            $case->destroy_after?->format('d.m.Y'),
            (int) now()->diffInDays($case->destroy_after, false),
        ])->all();

        return $this->render($request, $builder, 'Истекает в ближайшие '.$months.' мес.', [
            '№', 'Дело', 'Том', 'ФИО', 'Место', 'Уничтожить после', 'Осталось дней',
        ], $rows, ['по '.$until->format('d.m.Y'), 'записей: '.count($rows)], 'isteкает-'.$months.'m');
    }

    /**
     * I5 — «Заявки за период».
     */
    public function requests(Request $request, DocumentBuilder $builder)
    {
        $from = $request->date('date_from') ?? now()->startOfMonth();
        $to = $request->date('date_to') ?? now();

        $items = ArchiveRequest::query()
            ->with('department:id,name')
            ->whereDate('created_at', '>=', $from->toDateString())
            ->whereDate('created_at', '<=', $to->toDateString())
            ->orderBy('id')
            ->get();

        $rows = $items->map(fn (ArchiveRequest $item, int $index): array => [
            $index + 1,
            $item->request_number,
            $item->created_at?->format('d.m.Y'),
            $item->applicant_lastname,
            $item->department?->name,
            $item->case_description,
            $item->case_number,
            $item->status_label,
            $item->admin_comment,
        ])->all();

        return $this->render($request, $builder, 'Заявки за период', [
            '№', 'Номер', 'Дата', 'Заявитель', 'Отдел', 'Дело', 'Номер дела', 'Статус', 'Комментарий',
        ], $rows, [$from->format('d.m.Y').' — '.$to->format('d.m.Y'), 'заявок: '.count($rows)], 'zayavki-'.$from->format('Y-m-d'));
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    private function render(Request $request, DocumentBuilder $builder, string $title, array $columns, array $rows, array $meta, string $filename)
    {
        $meta[] = 'Дата: '.now()->format('d.m.Y');

        return match ($request->string('format')->toString()) {
            'docx' => $builder->docx($title, $columns, $rows, $meta, $filename),
            'pdf' => $builder->pdf($title, $columns, $rows, $meta, $filename),
            default => $builder->xlsx($title, $columns, $rows, $meta, $filename),
        };
    }
}
