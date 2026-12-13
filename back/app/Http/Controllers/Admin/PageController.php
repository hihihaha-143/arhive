<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ArchiveRequest;
use App\Models\Box;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Rack;
use App\Models\Shelf;
use App\Models\StoragePeriod;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Каркас админки: п.1. Содержимое разделов наполняется в п.3–п.8.
 */
class PageController extends Controller
{
    public function dashboard(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'requests_new' => ArchiveRequest::query()->where('status', 'new')->count(),
                'requests_total' => ArchiveRequest::query()->count(),
                'racks' => Rack::query()->count(),
                'shelves' => Shelf::query()->count(),
                'boxes' => Box::query()->count(),
                'storage_periods' => StoragePeriod::query()->count(),
                'departments' => Department::query()->count(),
                'employees' => Employee::query()->where('is_active', true)->count(),
            ],
        ]);
    }

    public function requests(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $items = ArchiveRequest::query()
            ->with('department:id,name')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ArchiveRequest $item): array => [
                'id' => $item->id,
                'number' => $item->request_number,
                'applicant' => $item->applicant_lastname,
                'department' => $item->department?->name,
                'case_description' => $item->case_description,
                'needed_until' => $item->needed_until?->toDateString(),
                'status' => $item->status,
                'status_label' => $item->status_label,
                'created_at' => $item->created_at?->format('d.m.Y H:i'),
            ]);

        return Inertia::render('Admin/Requests', [
            'items' => $items,
            'statuses' => ArchiveRequest::STATUSES,
            'filters' => ['status' => $status],
        ]);
    }

    public function cases(): Response
    {
        return Inertia::render('Admin/Placeholder', [
            'title' => 'Дела',
            'lead' => 'Реестр личных дел, тома, импорт из Excel/Word и массовые операции.',
            'stage' => 'п.4 ТЗ',
        ]);
    }

    public function storage(): Response
    {
        return Inertia::render('Admin/Placeholder', [
            'title' => 'Хранение',
            'lead' => 'Схема 8 × 4, коробки, заполненность по страницам.',
            'stage' => 'п.3 ТЗ',
        ]);
    }

    public function destruction(): Response
    {
        return Inertia::render('Admin/Placeholder', [
            'title' => 'Уничтожение',
            'lead' => 'Список «К уничтожению», акты по комплектам, снапшот состава.',
            'stage' => 'п.7 ТЗ',
        ]);
    }

    public function reports(): Response
    {
        return Inertia::render('Admin/Placeholder', [
            'title' => 'Отчёты',
            'lead' => 'Полная опись по архиву, опись коробки, экспорт Word / Excel / PDF.',
            'stage' => 'п.8 ТЗ',
        ]);
    }
}
