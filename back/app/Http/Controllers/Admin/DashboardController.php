<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ArchiveCase;
use App\Models\ArchiveRequest;
use App\Models\CaseLoan;
use App\Models\Box;
use App\Models\Rack;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $today = now()->toDateString();
        $endOfYear = now()->endOfYear()->toDateString();

        $racks = Rack::query()
            ->with(['shelves' => fn ($query) => $query->with([
                'boxes' => fn ($boxes) => $boxes
                    ->withCount('cases')
                    ->withSum('cases', 'pages_count'),
            ])])
            ->orderBy('sort_order')
            ->get()
            ->map(function (Rack $rack): array {
                $capacity = 0;
                $pages = 0;
                $cases = 0;
                $boxes = 0;

                foreach ($rack->shelves as $shelf) {
                    foreach ($shelf->boxes as $box) {
                        $capacity += (int) $box->capacity_pages;
                        $pages += (int) ($box->cases_sum_pages_count ?? 0);
                        $cases += (int) $box->cases_count;
                        $boxes++;
                    }
                }

                return [
                    'id' => $rack->id,
                    'code' => $rack->code,
                    'name' => $rack->name,
                    'boxes' => $boxes,
                    'cases' => $cases,
                    'capacity_pages' => $capacity,
                    'pages' => $pages,
                    'fill_percent' => $capacity > 0 ? (int) round($pages / $capacity * 100) : 0,
                ];
            });

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'cases_total' => ArchiveCase::count(),
                'cases_active' => ArchiveCase::where('status', 'active')->count(),
                'expiring_this_year' => ArchiveCase::query()
                    ->where('is_permanent', false)
                    ->whereNotNull('destroy_after')
                    ->where('status', '!=', 'destroyed')
                    ->whereDate('destroy_after', '>=', $today)
                    ->whereDate('destroy_after', '<=', $endOfYear)
                    ->count(),
                'overdue' => ArchiveCase::query()
                    ->where('is_permanent', false)
                    ->whereNotNull('destroy_after')
                    ->where('status', '!=', 'destroyed')
                    ->whereDate('destroy_after', '<', $today)
                    ->count(),
                'destroyed' => ArchiveCase::where('status', 'destroyed')->count(),
                'requests_new' => ArchiveRequest::where('status', 'new')->count(),
                'requests_total' => ArchiveRequest::count(),
                'boxes' => Box::count(),
                'boxes_on_floor' => Box::where('status', 'on_floor')->count(),
                'cases_without_place' => ArchiveCase::whereNull('box_id')->count(),
                'users' => User::count(),
                'issued_now' => CaseLoan::open()->count(),
                'overdue_returns' => CaseLoan::overdue()->count(),
            ],
            'racks' => $racks,
            'newRequests' => ArchiveRequest::query()
                ->where('status', 'new')
                ->with('department:id,name')
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (ArchiveRequest $request): array => [
                    'id' => $request->id,
                    'number' => $request->request_number,
                    'applicant' => $request->applicant_lastname,
                    'department' => $request->department?->name,
                    'case_description' => $request->case_description,
                    'created_at' => $request->created_at?->format('d.m.Y H:i'),
                ]),
            'floorBoxes' => Box::query()
                ->where('status', 'on_floor')
                ->orderBy('code')
                ->limit(10)
                ->get(['id', 'code', 'floor_note'])
                ->map(fn (Box $box): array => [
                    'id' => $box->id,
                    'code' => $box->code,
                    'floor_note' => $box->floor_note,
                ]),
            'withoutPlace' => ArchiveCase::query()
                ->whereNull('box_id')
                ->orderBy('case_number')
                ->limit(10)
                ->get(['id', 'case_number', 'volume_no', 'employee_fio'])
                ->map(fn (ArchiveCase $case): array => [
                    'id' => $case->id,
                    'display_number' => $case->display_number,
                    'employee_fio' => $case->employee_fio,
                ]),
            'upcomingDestruction' => ArchiveCase::query()
                ->where('is_permanent', false)
                ->whereNotNull('destroy_after')
                ->where('status', '!=', 'destroyed')
                ->orderBy('destroy_after')
                ->limit(10)
                ->get(['id', 'case_number', 'volume_no', 'employee_fio', 'destroy_after'])
                ->map(fn (ArchiveCase $case): array => [
                    'id' => $case->id,
                    'display_number' => $case->display_number,
                    'employee_fio' => $case->employee_fio,
                    'destroy_after' => $case->destroy_after?->format('d.m.Y'),
                    'days_left' => $case->destroy_after ? (int) now()->diffInDays($case->destroy_after, false) : null,
                ]),
        ]);
    }
}
