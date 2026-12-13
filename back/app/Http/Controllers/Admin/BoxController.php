<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BoxRequest;
use App\Models\Box;
use App\Models\Shelf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BoxController extends Controller
{
    public function show(Box $box): Response
    {
        $box->load('shelf.rack');
        $box->loadCount('cases');
        $box->loadSum('cases', 'pages_count');

        return Inertia::render('Admin/Boxes/Show', [
            'box' => [
                'id' => $box->id,
                'code' => $box->code,
                'position' => $box->position,
                'capacity_pages' => $box->capacity_pages,
                'status' => $box->status,
                'status_label' => $box->status_label,
                'floor_note' => $box->floor_note,
                'note' => $box->note,
                'shelf' => $box->shelf ? [
                    'id' => $box->shelf->id,
                    'code' => $box->shelf->code,
                    'level' => $box->shelf->level,
                    'rack_code' => $box->shelf->rack?->code,
                ] : null,
                'cases_count' => (int) $box->cases_count,
                'pages_count' => (int) ($box->cases_sum_pages_count ?? 0),
                'fill_percent' => $box->capacity_pages > 0
                    ? (int) round(((int) ($box->cases_sum_pages_count ?? 0)) / $box->capacity_pages * 100)
                    : 0,
            ],
            'otherBoxes' => Box::query()
                ->whereKeyNot($box->id)
                ->orderBy('code')
                ->get(['id', 'code'])
                ->map(fn (Box $other): array => ['id' => $other->id, 'code' => $other->code]),
            'shelves' => Shelf::query()
                ->with('rack:id,code')
                ->orderBy('rack_id')
                ->orderBy('level')
                ->get()
                ->map(fn (Shelf $shelf): array => [
                    'id' => $shelf->id,
                    'label' => $shelf->rack->code.'-'.$shelf->level,
                ]),
        ]);
    }

    public function store(BoxRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $shelfId = $data['shelf_id'] ?? null;

        Box::create([
            ...$data,
            'shelf_id' => $shelfId,
            'position' => $data['position'] ?? 0,
            'status' => $shelfId ? 'in_use' : 'on_floor',
        ]);

        return back()->with('success', 'Коробка добавлена.');
    }

    public function update(BoxRequest $request, Box $box): RedirectResponse
    {
        $data = $request->validated();
        $shelfId = $data['shelf_id'] ?? null;

        $box->update([
            ...$data,
            'shelf_id' => $shelfId,
            'status' => $shelfId ? 'in_use' : 'on_floor',
            'floor_note' => $shelfId ? null : ($data['floor_note'] ?? $box->floor_note),
        ]);

        return back()->with('success', 'Коробка сохранена.');
    }

    /**
     * Перевод коробки «на пол»: место освобождается, пометка обязательна.
     */
    public function toFloor(Request $request, Box $box): RedirectResponse
    {
        $data = $request->validate([
            'floor_note' => ['required', 'string', 'max:255'],
        ], [
            'floor_note.required' => 'Укажите, где именно лежит коробка.',
        ]);

        $box->update([
            'shelf_id' => null,
            'status' => 'on_floor',
            'floor_note' => $data['floor_note'],
        ]);

        return back()->with('success', 'Коробка переведена на пол.');
    }

    /**
     * Возврат коробки на полку.
     */
    public function toShelf(Request $request, Box $box): RedirectResponse
    {
        $data = $request->validate([
            'shelf_id' => ['required', 'integer', 'exists:shelves,id'],
        ], [
            'shelf_id.required' => 'Выберите полку.',
            'shelf_id.exists' => 'Такой полки нет.',
        ]);

        $box->update([
            'shelf_id' => $data['shelf_id'],
            'status' => 'in_use',
            'floor_note' => null,
        ]);

        return back()->with('success', 'Коробка поставлена на полку.');
    }

    public function destroy(Request $request, Box $box): RedirectResponse
    {
        $casesCount = $box->cases()->count();

        // В коробке есть дела: без переназначения не выводим.
        if ($casesCount > 0) {
            $reassignTo = $request->integer('reassign_to');

            if (! $reassignTo) {
                return back()->with(
                    'error',
                    "В коробке {$casesCount} дел. Выберите коробку, куда их перенести.",
                );
            }

            if ($reassignTo === $box->id || ! Box::whereKey($reassignTo)->exists()) {
                return back()->with('error', 'Нельзя перенести дела в эту же или несуществующую коробку.');
            }

            $box->cases()->update(['box_id' => $reassignTo, 'updated_at' => now()]);
        }

        $box->update(['status' => 'removed']);
        $box->delete();

        return redirect()
            ->route('admin.storage')
            ->with('success', $casesCount > 0
                ? "Коробка выведена, {$casesCount} дел перенесено."
                : 'Коробка выведена из использования.');
    }
}
