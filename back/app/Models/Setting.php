<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Простые настройки «ключ → значение»: реквизиты для шапки документов.
 * Экран настроек появится в K3, до этого значения задаются сидером или отсюда.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const ORG_NAME = 'org_name';
    public const ORG_RESPONSIBLE = 'org_responsible';

    public static function get(string $key, ?string $default = null): ?string
    {
        return Cache::rememberForever('setting:'.$key, fn (): ?string => static::query()
            ->where('key', $key)
            ->value('value') ?? $default);
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('setting:'.$key);
    }

    /**
     * @return array<string, string|null>
     */
    public static function documentHeader(): array
    {
        return [
            'org_name' => static::get(self::ORG_NAME, config('arhive.org_name')),
            'responsible' => static::get(self::ORG_RESPONSIBLE, config('arhive.org_responsible')),
            'date' => now()->format('d.m.Y'),
        ];
    }
}
