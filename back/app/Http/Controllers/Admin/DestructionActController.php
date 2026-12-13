<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DestructionActExporter;
use App\Http\Controllers\Controller;
use App\Models\ArchiveCase;
use App\Models\DestructionAct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DestructionActController extends Controller
{
    public function index(): Response
    {
        $acts = DestructionAct::query()
            ->withCount('cases')
            ->latest('id')
            ->get()
            ->map(fn (DestructionAct $act): array => [
                'id' => $act->id,
                'number' => $act->act_number,
                'date' => $act->act_date?->format('d.m.Y'),
                'cases_count' => $act->cases_count,
                'author' => $act->author?->name,
                'created_at' => $act->created_at?->format('d.m.Y H:i'),
            ]);

        return Inertia::render('Admin/Destruction/Acts', ['acts' => $acts]);
    }

    /**
     * Формирование акта по выбранным комплектам.
     * Комплект допускается только целиком и только если срок истёк у всех томов.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'case_numbers' => ['required', 'array', 'min:1'],
            'case_numbers.*' => ['string', 'max:64'],
        ], [
            'case_numbers.required' => 'Выберите хотя бы одно дело.',
        ]);

        $year = (int) $request->input('year', now()->year);
        $endOfYear = Carbon::create($year, 12, 31)->endOfDay();

        $cases = ArchiveCase::query()
            ->with('box')
            ->whereIn('case_number', $data['case_numbers'])
            ->where('status', '!=', 'destroyed')
            ->orderBy('case_number')
            ->orderBy('volume_no')
            ->get();

        if ($cases->isEmpty()) {
            return back()->with('error', 'Выбранные дела не найдены.');
        }

        $blockers = [];

        foreach ($cases->groupBy('case_number') as $number => $volumes) {
            foreach ($volumes as $volume) {
                if ($volume->is_permanent) {
                    $blockers[] = "дело {$number}: том {$volume->volume_no} — постоянное хранение";
                } elseif (! $volume->destroy_after || $volume->destroy_after->gt($endOfYear)) {
                    $blockers[] = "дело {$number}: том {$volume->volume_no} — срок до "
                        .($volume->destroy_after?->format('d.m.Y') ?? 'не задан');
                } elseif ($volume->status === 'issued') {
                    $blockers[] = "дело {$number}: том {$volume->volume_no} — выдан, не возвращён";
                }
            }
        }

        if ($blockers !== []) {
            return back()->with('error', 'Акт не сформирован. '.implode('; ', $blockers).'.');
        }

        $act = DB::transaction(function () use ($cases, $year, $request): DestructionAct {
            // Номер считаем один раз: снапшот и запись должны совпадать.
            $number = DestructionAct::nextNumber((int) now()->format('Y'));

            $act = DestructionAct::create([
                'act_number' => $number,
                'act_date' => now()->toDateString(),
                'formed_by' => $request->user()->id,
                // Снапшот: печатная форма собирается только из него (H9).
                'snapshot' => [
                    'act_number' => $number,
                    'year' => $year,
                    'items' => $cases->map(fn (ArchiveCase $case): array => [
                        'case_number' => $case->case_number,
                        'volume_no' => $case->volume_no,
                        'employee_fio' => $case->employee_fio,
                        'archived_at' => $case->archived_at?->toDateString(),
                        'retention_years' => $case->retention_years,
                        'retention_basis' => $case->retention_basis,
                        'destroy_after' => $case->destroy_after?->toDateString(),
                        'pages_count' => $case->pages_count,
                        'box_code' => $case->box?->code,
                    ])->values()->all(),
                ],
            ]);

            ArchiveCase::query()
                ->whereIn('id', $cases->pluck('id'))
                ->update([
                    'status' => 'destroyed',
                    'destroyed_at' => now()->toDateString(),
                    'destruction_act_id' => $act->id,
                    'updated_at' => now(),
                ]);

            return $act;
        });

        return redirect()
            ->route('admin.acts.show', $act)
            ->with('success', 'Акт '.$act->act_number.' сформирован.');
    }

    public function show(DestructionAct $act): Response
    {
        return Inertia::render('Admin/Destruction/ActShow', [
            'act' => [
                'id' => $act->id,
                'number' => $act->act_number,
                'date' => $act->act_date?->format('d.m.Y'),
                'author' => $act->author?->name,
                'items' => $act->snapshot['items'] ?? [],
            ],
        ]);
    }

    public function download(Request $request, DestructionAct $act, DestructionActExporter $exporter)
    {
        return $request->string('format')->toString() === 'pdf'
            ? $exporter->pdf($act)
            : $exporter->docx($act);
    }
}
