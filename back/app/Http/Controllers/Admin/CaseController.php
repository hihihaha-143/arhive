<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkCaseRequest;
use App\Http\Requests\Admin\CaseRequest;
use App\Models\ArchiveCase;
use App\Models\Box;
use App\Models\Rack;
use App\Models\StoragePeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CaseController extends Controller
{
    private const SORTABLE = [
        'number' => 'case_number',
        'fio' => 'employee_fio',
        'archived' => 'archived_at',
        'destroy' => 'destroy_after',
        'pages' => 'pages_count',
    ];

    public function index(Request $request): Response
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'rack_id' => $request->string('rack_id')->toString(),
            'shelf_id' => $request->string('shelf_id')->toString(),
            'box_id' => $request->string('box_id')->toString(),
            'status' => $request->string('status')->toString(),
            'year' => $request->string('year')->toString(),
            'place' => $request->string('place')->toString(),
            'expiring' => $request->string('expiring')->toString(),
            'trashed' => $request->boolean('trashed') ? '1' : '',
        ];

        $sort = array_key_exists($request->string('sort')->toString(), self::SORTABLE)
            ? $request->string('sort')->toString()
            : 'number';
        $dir = $request->string('dir')->toString() === 'desc' ? 'desc' : 'asc';

        $cases = ArchiveCase::query()
            ->when($filters['trashed'] === '1', fn ($query) => $query->onlyTrashed())
            ->with('box.shelf.rack')
            ->search($filters['q'])
            ->when($filters['rack_id'] !== '', fn ($query) => $query->whereHas(
                'box.shelf',
                fn ($shelf) => $shelf->where('rack_id', $filters['rack_id']),
            ))
            ->when($filters['shelf_id'] !== '', fn ($query) => $query->whereHas(
                'box',
                fn ($box) => $box->where('shelf_id', $filters['shelf_id']),
            ))
            ->when($filters['box_id'] !== '', fn ($query) => $query->where('box_id', $filters['box_id']))
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['year'] !== '', fn ($query) => $query->whereYear('archived_at', (int) $filters['year']))
            ->when($filters['place'] === 'floor', fn ($query) => $query->onFloor())
            ->when($filters['place'] === 'none', fn ($query) => $query->withoutPlace())
            ->when($filters['expiring'] === 'expired', fn ($query) => $query
                ->whereNotNull('destroy_after')
                ->whereDate('destroy_after', '<=', now()))
            ->when($filters['expiring'] === 'this_year', fn ($query) => $query
                ->whereNotNull('destroy_after')
                ->whereYear('destroy_after', now()->year))
            ->orderBy(self::SORTABLE[$sort], $dir)
            ->orderBy('volume_no')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ArchiveCase $case): array => [
                'id' => $case->id,
                'case_number' => $case->case_number,
                'volume_no' => $case->volume_no,
                'display_number' => $case->display_number,
                'employee_fio' => $case->employee_fio,
                'box_code' => $case->box?->code,
                'place' => $this->placeLabel($case),
                'archived_at' => $case->archived_at?->format('d.m.Y'),
                'retention' => $case->is_permanent ? 'постоянно' : $case->retention_years,
                'destroy_after' => $case->destroy_after?->format('d.m.Y'),
                'pages_count' => $case->pages_count,
                'status' => $case->status,
                'status_label' => $case->status_label,
                'is_permanent' => $case->is_permanent,
                'days_overdue' => $case->destroy_after && $case->destroy_after->isPast()
                    ? (int) $case->destroy_after->diffInDays(now())
                    : 0,
            ]);

        return Inertia::render('Admin/Cases/Index', [
            'cases' => $cases,
            'filters' => $filters,
            'sort' => ['field' => $sort, 'dir' => $dir],
            'options' => [
                'racks' => Rack::orderBy('sort_order')->get(['id', 'code']),
                'shelves' => \App\Models\Shelf::query()
                    ->with('rack:id,code')
                    ->orderBy('rack_id')
                    ->orderBy('level')
                    ->get()
                    ->map(fn ($shelf): array => [
                        'id' => $shelf->id,
                        'label' => $shelf->rack->code.'-'.$shelf->level,
                    ]),
                'boxes' => Box::orderBy('code')->get(['id', 'code'])
                    ->map(fn (Box $box): array => ['id' => $box->id, 'code' => $box->code]),
                'floorBoxes' => Box::where('status', 'on_floor')->orderBy('code')->get(['id', 'code'])
                    ->map(fn (Box $box): array => ['id' => $box->id, 'code' => $box->code]),
                'statuses' => ArchiveCase::STATUSES,
                // Годы считаем в PHP: YEAR() есть в MySQL, но не в SQLite (тесты).
                'years' => ArchiveCase::query()
                    ->whereNotNull('archived_at')
                    ->pluck('archived_at')
                    ->map(fn ($date): int => (int) substr((string) $date, 0, 4))
                    ->unique()
                    ->sortDesc()
                    ->values(),
            ],
        ]);
    }

    public function show(ArchiveCase $case): Response
    {
        $case->load('box.shelf.rack');

        $activities = \Spatie\Activitylog\Models\Activity::query()
            ->where('subject_type', ArchiveCase::class)
            ->where('subject_id', $case->id)
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn ($activity): array => [
                'id' => $activity->id,
                'event' => $activity->event,
                'causer' => $activity->causer?->name,
                'created_at' => $activity->created_at?->format('d.m.Y H:i'),
                'changes' => collect($activity->attribute_changes['attributes'] ?? [])
                    ->map(fn ($value, $field) => [
                        'field' => $field,
                        'old' => $activity->attribute_changes['old'][$field] ?? null,
                        'new' => $value,
                    ])
                    ->values(),
            ]);

        $volumes = ArchiveCase::query()
            ->ofCase($case->case_number)
            ->with('box.shelf.rack')
            ->orderBy('volume_no')
            ->get();

        return Inertia::render('Admin/Cases/Show', [
            'case' => $this->toArray($case),
            'volumes' => $volumes->map(fn (ArchiveCase $volume): array => [
                'id' => $volume->id,
                'volume_no' => $volume->volume_no,
                'display_number' => $volume->display_number,
                'box_code' => $volume->box?->code,
                'place' => $this->placeLabel($volume),
                'archived_at' => $volume->archived_at?->format('d.m.Y'),
                'destroy_after' => $volume->destroy_after?->format('d.m.Y'),
                'pages_count' => $volume->pages_count,
                'status_label' => $volume->status_label,
                'is_current' => $volume->id === $case->id,
            ]),
            'statuses' => ArchiveCase::STATUSES,
            'activities' => $activities,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Cases/Form', [
            'case' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function edit(ArchiveCase $case): Response
    {
        return Inertia::render('Admin/Cases/Form', [
            'case' => $this->toArray($case),
            'options' => $this->formOptions(),
        ]);
    }

    public function store(CaseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_permanent'] = (bool) ($data['is_permanent'] ?? false);
        $data['retention_years'] = $data['is_permanent'] ? null : ($data['retention_years'] ?? null);
        $data['volume_no'] = $data['volume_no'] ?? 1;

        $case = ArchiveCase::create([
            ...$data,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.cases.show', $case)
            ->with('success', 'Дело заведено.');
    }

    public function update(CaseRequest $request, ArchiveCase $case): RedirectResponse
    {
        $data = $request->validated();
        $data['is_permanent'] = (bool) ($data['is_permanent'] ?? false);
        $data['retention_years'] = $data['is_permanent'] ? null : ($data['retention_years'] ?? null);

        $case->update([
            ...$data,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Дело сохранено.');
    }

    public function destroy(ArchiveCase $case): RedirectResponse
    {
        $case->delete();

        return redirect()
            ->route('admin.cases.index')
            ->with('success', 'Дело удалено (можно восстановить из корзины).');
    }

    public function restore(int $id): RedirectResponse
    {
        ArchiveCase::withTrashed()->findOrFail($id)->restore();

        return back()->with('success', 'Дело восстановлено.');
    }

    /**
     * Массовые операции: в коробку, без места, статус, срок, удаление, восстановление.
     */
    public function bulk(BulkCaseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $ids = $data['ids'];
        $action = $data['action'];

        if ($action === 'restore') {
            $count = ArchiveCase::withTrashed()->whereIn('id', $ids)->restore();

            return back()->with('success', "Восстановлено: {$count}.");
        }

        $query = ArchiveCase::query()->whereIn('id', $ids);

        // «Переместить комплект» — добавить все тома выбранных дел.
        if (! empty($data['with_volumes'])) {
            $numbers = ArchiveCase::whereIn('id', $ids)->pluck('case_number')->unique()->all();
            $ids = ArchiveCase::whereIn('case_number', $numbers)->pluck('id')->all();
            $query = ArchiveCase::query()->whereIn('id', $ids);
        }

        $count = match ($action) {
            'move_box', 'to_floor' => $query->update([
                'box_id' => $data['box_id'],
                'updated_at' => now(),
            ]),
            'clear_place' => $query->update(['box_id' => null, 'updated_at' => now()]),
            'status' => $query->update([
                'status' => $data['status'],
                'updated_at' => now(),
            ]),
            'retention' => ArchiveCase::whereIn('id', $ids)->get()->each(function (ArchiveCase $case) use ($data): void {
                $permanent = (bool) ($data['is_permanent'] ?? false);
                $case->is_permanent = $permanent;
                $case->retention_years = $permanent ? null : ($data['retention_years'] ?? $case->retention_years);
                $case->save();
            })->count(),
            'delete' => $query->delete(),
            default => 0,
        };

        return back()->with('success', "Обработано записей: {$count}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(ArchiveCase $case): array
    {
        return [
            'id' => $case->id,
            'case_number' => $case->case_number,
            'volume_no' => $case->volume_no,
            'display_number' => $case->display_number,
            'employee_fio' => $case->employee_fio,
            'employee_address' => $case->employee_address,
            'employee_birth_date' => $case->employee_birth_date?->toDateString(),
            'employee_position' => $case->employee_position,
            'box_id' => $case->box_id,
            'box_code' => $case->box?->code,
            'place' => $this->placeLabel($case),
            'archived_at' => $case->archived_at?->toDateString(),
            'retention_years' => $case->retention_years,
            'retention_basis' => $case->retention_basis,
            'is_permanent' => $case->is_permanent,
            'destroy_after' => $case->destroy_after?->toDateString(),
            'pages_count' => $case->pages_count,
            'status' => $case->status,
            'status_label' => $case->status_label,
            'notes' => $case->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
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
            'periods' => StoragePeriod::orderBy('sort_order')->get(['id', 'label', 'years', 'is_permanent']),
            'statuses' => ArchiveCase::STATUSES,
        ];
    }

    private function placeLabel(ArchiveCase $case): string
    {
        if (! $case->box) {
            return 'без места';
        }

        if ($case->box->status === 'on_floor') {
            return 'на полу'.($case->box->floor_note ? ': '.$case->box->floor_note : '');
        }

        return $case->box->code;
    }
}
