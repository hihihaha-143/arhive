<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['act_number', 'act_date', 'formed_by', 'file_path', 'snapshot', 'note'])]
class DestructionAct extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'act_date' => 'date',
            'snapshot' => 'array',
        ];
    }

    public function cases(): HasMany
    {
        return $this->hasMany(ArchiveCase::class, 'destruction_act_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'formed_by');
    }

    /**
     * Номер акта формата А-2026-0001.
     */
    public static function nextNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = sprintf('А-%d-', $year);

        $last = static::query()
            ->where('act_number', 'like', $prefix.'%')
            ->orderByDesc('act_number')
            ->value('act_number');

        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['act_number', 'act_date', 'note'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('act');
    }

}
