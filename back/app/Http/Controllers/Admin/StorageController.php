<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Box;
use App\Models\Rack;
use App\Models\Shelf;
use Inertia\Inertia;
use Inertia\Response;

class StorageController extends Controller
{
    /**
     * Визуальная схема: 8 стеллажей × 4 полки, коробки на полках.
     */
    public function index(): Response
    {
        $racks = Rack::query()
            ->with(['shelves' => fn ($query) => $query->orderByDesc('level')->with('boxes')])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Rack $rack): array => [
                'id' => $rack->id,
                'code' => $rack->code,
                'name' => $rack->name,
                'shelves' => $rack->shelves->map(fn (Shelf $shelf): array => [
                    'id' => $shelf->id,
                    'level' => $shelf->level,
                    'code' => $shelf->code,
                    'boxes' => $shelf->boxes->map(fn (Box $box): array => [
                        'id' => $box->id,
                        'code' => $box->code,
                        'capacity_pages' => $box->capacity_pages,
                        'position' => $box->position,
                        // Заполненность по страницам появится вместе с делами (п.4).
                        'cases_count' => 0,
                        'pages_count' => 0,
                        'fill_percent' => 0,
                    ]),
                ]),
            ]);

        return Inertia::render('Admin/Storage/Index', [
            'racks' => $racks,
            'floorBoxes' => Box::query()
                ->where('status', 'on_floor')
                ->orderBy('code')
                ->get()
                ->map(fn (Box $box): array => [
                    'id' => $box->id,
                    'code' => $box->code,
                    'floor_note' => $box->floor_note,
                    'capacity_pages' => $box->capacity_pages,
                ]),
            'shelves' => Shelf::query()
                ->with('rack:id,code')
                ->orderBy('rack_id')
                ->orderBy('level')
                ->get()
                ->map(fn (Shelf $shelf): array => [
                    'id' => $shelf->id,
                    'label' => $shelf->rack->code.'-'.$shelf->level,
                ]),
            'stats' => [
                'racks' => Rack::count(),
                'shelves' => Shelf::count(),
                'boxes' => Box::count(),
                'on_floor' => Box::where('status', 'on_floor')->count(),
                'removed' => Box::onlyTrashed()->count(),
            ],
        ]);
    }
}
