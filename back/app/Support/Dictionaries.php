<?php

namespace App\Support;

use App\Models\Box;
use App\Models\Department;
use App\Models\Rack;
use App\Models\Shelf;
use App\Models\StoragePeriod;
use Illuminate\Support\Facades\Cache;

/**
 * Кэш справочников (ТЗ §6): стеллажи, полки, коробки, отделы, сроки.
 * Сбрасывается при любом изменении соответствующей модели.
 */
class Dictionaries
{
    public const KEYS = ['dict.racks', 'dict.shelves', 'dict.boxes', 'dict.departments', 'dict.periods'];

    /**
     * @return array<int, array{id: int, code: string}>
     */
    public static function racks(): array
    {
        return Cache::rememberForever('dict.racks', fn (): array => Rack::query()
            ->orderBy('sort_order')
            ->get(['id', 'code'])
            ->map(fn (Rack $rack): array => ['id' => $rack->id, 'code' => $rack->code])
            ->all());
    }

    /**
     * @return array<int, array{id: int, label: string}>
     */
    public static function shelves(): array
    {
        return Cache::rememberForever('dict.shelves', fn (): array => Shelf::query()
            ->with('rack:id,code')
            ->orderBy('rack_id')
            ->orderBy('level')
            ->get()
            ->map(fn (Shelf $shelf): array => [
                'id' => $shelf->id,
                'label' => $shelf->rack->code.'-'.$shelf->level,
            ])
            ->all());
    }

    /**
     * @return array<int, array{id: int, code: string, place: string}>
     */
    public static function boxes(): array
    {
        return Cache::rememberForever('dict.boxes', fn (): array => Box::query()
            ->with('shelf.rack')
            ->orderBy('code')
            ->get()
            ->map(fn (Box $box): array => [
                'id' => $box->id,
                'code' => $box->code,
                'place' => $box->shelf
                    ? ($box->shelf->rack?->code.' / '.$box->shelf->code)
                    : 'на полу',
            ])
            ->all());
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    public static function departments(): array
    {
        return Cache::rememberForever('dict.departments', fn (): array => Department::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Department $department): array => ['id' => $department->id, 'name' => $department->name])
            ->all());
    }

    /**
     * @return array<int, array{id: int, label: string, years: int|null, is_permanent: bool}>
     */
    public static function periods(): array
    {
        return Cache::rememberForever('dict.periods', fn (): array => StoragePeriod::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (StoragePeriod $period): array => [
                'id' => $period->id,
                'label' => $period->label,
                'years' => $period->years,
                'is_permanent' => $period->is_permanent,
            ])
            ->all());
    }

    public static function forget(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget($key);
        }
    }
}
