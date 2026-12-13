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
