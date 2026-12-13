<?php

namespace App\Http\Controllers;

use App\Exports\RequestBlankExporter;
use App\Http\Requests\StoreArchiveRequestRequest;
use App\Models\ArchiveRequest;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicRequestController extends Controller
{
    /**
     * Страница входа администратора + точка входа заявителя.
     */
    public function home(): Response|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('Auth/Login', [
            'departments' => Department::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name']),

            'employees' => Employee::query()
                ->where('is_active', true)
                ->with('department:id,name')
                ->orderBy('lastname')
                ->get()
                ->map(fn (Employee $employee): array => [
                    'id' => $employee->id,
                    'fio' => $employee->fio,
                    'department_id' => $employee->department_id,
                    'department' => $employee->department?->name,
                ]),

            'defaults' => [
                'needed_until' => now()->addDays(14)->toDateString(),
            ],
        ]);
    }

    /**
     * Публичная заявка: без авторизации, honeypot + throttle в маршруте.
     */
    public function store(StoreArchiveRequestRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Honeypot сработал: заявку не создаём, но бота не разубеждаем.
        if (! empty($data['website'])) {
            return redirect()->route('home');
        }

        unset($data['website']);

        $record = retry(3, function () use ($data, $request): ArchiveRequest {
            return ArchiveRequest::create([
                ...$data,
                'status' => 'new',
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
            ]);
        }, 50, fn (\Throwable $e): bool => $e instanceof UniqueConstraintViolationException);

        return redirect()->route('requests.status', ['token' => $record->public_token]);
    }

    /**
     * Статус заявки по токену. Чужую заявку получить нельзя — токен и есть доступ.
     */
    public function status(string $token): Response
    {
        $record = ArchiveRequest::query()
            ->with('department:id,name')
            ->where('public_token', $token)
            ->firstOrFail();

        return Inertia::render('Public/RequestStatus', [
            'request' => [
                'number' => $record->request_number,
                'status' => $record->status,
                'status_label' => $record->status_label,
                'applicant' => $record->applicant_lastname,
                'department' => $record->department?->name,
                'case_description' => $record->case_description,
                'reason' => $record->reason,
                'needed_until' => $record->needed_until?->toDateString(),
                'created_at' => $record->created_at?->format('d.m.Y H:i'),
                'admin_comment' => $record->admin_comment,
                'token' => $record->public_token,
            ],
        ]);
    }

    /**
     * Заполненный бланк заявки: Word или PDF (?format=pdf).
     */
    public function blank(string $token, Request $request, RequestBlankExporter $exporter)
    {
        $record = ArchiveRequest::query()
            ->with('department:id,name')
            ->where('public_token', $token)
            ->firstOrFail();

        return $request->string('format')->toString() === 'pdf'
            ? $exporter->pdf($record)
            : $exporter->docx($record);
    }

    /**
     * Пустой бланк для ручного заполнения.
     */
    public function blankTemplate(Request $request, RequestBlankExporter $exporter)
    {
        return $request->string('format')->toString() === 'pdf'
            ? $exporter->pdf(null)
            : $exporter->docx(null);
    }
}
