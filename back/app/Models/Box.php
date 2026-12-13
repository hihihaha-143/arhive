<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

#[Fillable(['shelf_id', 'code', 'position', 'capacity_pages', 'status', 'floor_note', 'note'])]
class Box extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUSES = [
        'in_use' => 'На полке',
        'on_floor' => 'На полу',
        'removed' => 'Выведена',
    ];

    protected function casts(): array
    {
        return [
            'capacity_pages' => 'integer',
            'position' => 'integer',
        ];
    }

    public function shelf(): BelongsTo
    {
        return $this->belongsTo(Shelf::class);
    }

    public function cases(): HasMany
    {
        return $this->hasMany(ArchiveCase::class, 'box_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'shelf_id', 'position', 'capacity_pages', 'status', 'floor_note', 'note'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('box');
    }

}
