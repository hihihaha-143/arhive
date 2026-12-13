<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShelfRequest;
use App\Models\Box;
use App\Models\Rack;
use App\Models\Shelf;
use Illuminate\Http\RedirectResponse;

class ShelfController extends Controller
{
    public function store(ShelfRequest $request, Rack $rack): RedirectResponse
    {
        $rack->shelves()->create($request->validated());

        return back()->with('success', 'Полка добавлена.');
    }

    public function update(ShelfRequest $request, Shelf $shelf): RedirectResponse
    {
        $shelf->update($request->validated());

        return back()->with('success', 'Полка сохранена.');
    }

    public function destroy(Shelf $shelf): RedirectResponse
    {
        if (Box::where('shelf_id', $shelf->id)->exists()) {
            return back()->with('error', 'На полке есть коробки — сначала перенесите их.');
        }

        $shelf->delete();

        return back()->with('success', 'Полка удалена.');
    }
}
