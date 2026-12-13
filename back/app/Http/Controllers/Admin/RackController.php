<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RackRequest;
use App\Models\Rack;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RackController extends Controller
{
    public function index(): Response
    {
        $racks = Rack::query()
            ->withCount(['shelves'])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Rack $rack): array => [
                'id' => $rack->id,
                'code' => $rack->code,
                'name' => $rack->name,
                'sort_order' => $rack->sort_order,
                'shelves_count' => $rack->shelves_count,
                'boxes_count' => \App\Models\Box::query()
                    ->whereIn('shelf_id', $rack->shelves()->pluck('id'))
                    ->count(),
                'shelves' => $rack->shelves()
                    ->withCount('boxes')
                    ->orderBy('level')
                    ->get()
                    ->map(fn ($shelf): array => [
                        'id' => $shelf->id,
                        'level' => $shelf->level,
                        'code' => $shelf->code,
                        'boxes_count' => $shelf->boxes_count,
                    ]),
            ]);

        return Inertia::render('Admin/Racks/Index', ['racks' => $racks]);
    }

    public function update(RackRequest $request, Rack $rack): RedirectResponse
    {
        $rack->update($request->validated());

        return back()->with('success', 'Стеллаж сохранён.');
    }
}
