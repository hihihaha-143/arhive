<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DocumentBuilder;
use App\Http\Controllers\Controller;
use App\Models\ArchiveCase;
use App\Models\CaseLoan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'state' => $request->string('state')->toString() ?: 'open',
            'q' => $request->string('q')->trim()->toString(),
            'date_from' => $request->string('date_from')->toString(),
            'date_to' => $request->string('date_to')->toString(),
        ];

        $query = CaseLoan::query()
            ->with(['case:id,case_number,volume_no,employee_fio', 'request:id,request_number'])
            ->when($filters['state'] === 'open', fn ($q) => $q->open())
            ->when($filters['state'] === 'overdue', fn ($q) => $q->overdue())
            ->when($filters['state'] === 'closed', fn ($q) => $q->whereNotNull('returned_at'))
            ->when($filters['q'] !== '', fn ($q) => $q->where(function ($inner) use ($filters): void {
                $inner->where('issued_to', 'like', '%'.$filters['q'].'%')
                    ->orWhereHas('case', fn ($case) => $case->where('case_number', 'like', '%'.$filters['q'].'%'));
            }))
            ->when($filters['date_from'] !== '', fn ($q) => $q->whereDate('issued_at', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($q) => $q->whereDate('issued_at', '<=', $filters['date_to']))
            ->latest('id');

        $loans = $query->paginate(20)->withQueryString()->through(fn (CaseLoan $loan): array => [
            'id' => $loan->id,
            'case_id' => $loan->case_id,
            'case_number' => $loan->case?->case_number,
            'volume_no' => $loan->case?->volume_no,
            'employee_fio' => $loan->case?->employee_fio,
            'issued_to' => $loan->issued_to,
            'issued_department' => $loan->issued_department,
            'issued_at' => $loan->issued_at?->format('d.m.Y'),
            'due_at' => $loan->due_at?->format('d.m.Y'),
            'returned_at' => $loan->returned_at?->format('d.m.Y'),
            'is_open' => $loan->is_open,
            'days_overdue' => $loan->days_overdue,
            'request_number' => $loan->request?->request_number,
        ]);

        return Inertia::render('Admin/Loans/Index', [
            'loans' => $loans,
            'filters' => $filters,
            'stats' => [
                'open' => CaseLoan::open()->count(),
                'overdue' => CaseLoan::overdue()->count(),
            ],
        ]);
    }

    /**
     * Выдача тома или комплекта. Повторно выдать уже выданный том нельзя.
     */
    public function issue(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'case_id' => ['required', 'integer', 'exists:cases,id'],
            'with_volumes' => ['boolean'],
            'issued_to' => ['required', 'string', 'max:255'],
            'issued_department' => ['nullable', 'string', 'max:255'],
            'issued_at' => ['required', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'request_id' => ['nullable', 'integer', 'exists:archive_requests,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'issued_to.required' => 'Укажите, кому выдаётся дело.',
            'issued_at.required' => 'Укажите дату выдачи.',
            'due_at.after_or_equal' => 'Срок возврата не может быть раньше даты выдачи.',
        ]);

        $base = ArchiveCase::findOrFail($data['case_id']);

        $cases = ($data['with_volumes'] ?? false)
            ? ArchiveCase::where('case_number', $base->case_number)->where('status', '!=', 'destroyed')->get()
            : collect([$base]);

        $issues = [];
        $issued = 0;

        DB::transaction(function () use ($cases, $data, $request, &$issued, &$issues): void {
            foreach ($cases as $case) {
                if (CaseLoan::where('case_id', $case->id)->open()->exists()) {
                    $issues[] = 'том '.$case->volume_no.' уже выдан';

                    continue;
                }

                CaseLoan::create([
                    'case_id' => $case->id,
                    'request_id' => $data['request_id'] ?? null,
                    'issued_to' => $data['issued_to'],
                    'issued_department' => $data['issued_department'] ?? null,
                    'issued_at' => $data['issued_at'],
                    'due_at' => $data['due_at'] ?? null,
                    'issued_by' => $request->user()->id,
                    'note' => $data['note'] ?? null,
                ]);

                $case->update(['status' => 'issued']);
                $issued++;
            }
        });

        if ($issued === 0) {
            return back()->with('error', 'Не выдано: '.implode('; ', $issues).'.');
        }

        $message = 'Выдано томов: '.$issued.'.';

        if ($issues !== []) {
            $message .= ' Не выдано: '.implode('; ', $issues).'.';
        }

        return back()->with('success', $message);
    }

    public function returnLoan(Request $request, CaseLoan $loan): RedirectResponse
    {
        if (! $loan->is_open) {
            return back()->with('error', 'По этой выдаче возврат уже зафиксирован.');
        }

        $data = $request->validate([
            'returned_at' => ['required', 'date', 'after_or_equal:'.$loan->issued_at->toDateString()],
        ], [
            'returned_at.required' => 'Укажите дату возврата.',
            'returned_at.after_or_equal' => 'Дата возврата раньше даты выдачи.',
        ]);

        DB::transaction(function () use ($loan, $data): void {
            $loan->update(['returned_at' => $data['returned_at']]);

            $openCount = CaseLoan::where('case_id', $loan->case_id)->open()->count();

            if ($openCount === 0) {
                $loan->case?->update(['status' => 'active']);
            }
        });

        if ($loan->request_id) {
            return back()->with('success', 'Возврат зафиксирован. Заявка '.$loan->request?->request_number.' — можно закрыть её в карточке заявки.');
        }

        return back()->with('success', 'Возврат зафиксирован.');
    }

    /**
     * Журнал выдач в Excel (O7).
     */
    public function export(Request $request, DocumentBuilder $builder)
    {
        $loans = CaseLoan::query()
            ->with(['case', 'request'])
            ->when($request->string('state')->toString() === 'open', fn ($q) => $q->open())
            ->when($request->string('state')->toString() === 'overdue', fn ($q) => $q->overdue())
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('issued_at', '>=', $request->string('date_from')->toString()))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('issued_at', '<=', $request->string('date_to')->toString()))
            ->latest('id')
            ->get();

        $rows = $loans->map(fn (CaseLoan $loan, int $index): array => [
            $index + 1,
            $loan->case?->case_number,
            $loan->case?->volume_no,
            $loan->case?->employee_fio,
            $loan->issued_to,
            $loan->issued_department,
            $loan->issued_at?->format('d.m.Y'),
            $loan->due_at?->format('d.m.Y'),
            $loan->returned_at?->format('d.m.Y'),
            $loan->returned_at === null ? 'открыта' : 'закрыта',
            $loan->days_overdue > 0 ? $loan->days_overdue : null,
        ])->all();

        return $builder->xlsx(
            'Журнал выдач дел',
            ['№', 'Дело', 'Том', 'ФИО', 'Кому выдано', 'Отдел', 'Выдано', 'Срок возврата', 'Возвращено', 'Состояние', 'Просрочено, дней'],
            $rows,
            ['записей: '.count($rows), 'Дата: '.now()->format('d.m.Y')],
            'zhurnal-vydach-'.now()->format('Y-m-d'),
        );
    }
}
