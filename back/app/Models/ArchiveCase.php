<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

/**
 * Один физический том. Дело целиком — все строки с одинаковым case_number.
 *
 * Класс назван ArchiveCase, потому что `case` — зарезервированное слово PHP.
 */
#[Fillable([
    'case_number', 'volume_no', 'employee_fio', 'employee_address', 'employee_birth_date',
    'employee_position', 'box_id', 'archived_at', 'retention_years', 'retention_basis',
    'is_permanent', 'pages_count', 'status', 'notes', 'created_by', 'updated_by',
])]
class ArchiveCase extends Model
{
    use LogsActivity, SoftDeletes;

    protected $table = 'cases';

    public const STATUSES = [
        'active' => 'На хранении',
        'on_request' => 'По заявке',
        'issued' => 'Выдано',
        'destroyed' => 'Уничтожено',
        'archived_forever' => 'Постоянно',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'date',
            'destroy_after' => 'date',
            'destroyed_at' => 'date',
            'employee_birth_date' => 'date',
            'is_permanent' => 'boolean',
            'retention_years' => 'integer',
            'volume_no' => 'integer',
            'pages_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $case): void {
            $case->destroy_after = $case->computeDestroyAfter();
            $case->status = $case->is_permanent ? 'archived_forever' : $case->status;
        });
    }

    /**
     * destroy_after = archived_at + retention_years; для «постоянно» — null.
     */
    public function computeDestroyAfter(): ?string
    {
        if ($this->is_permanent || ! $this->archived_at || ! $this->retention_years) {
            return null;
        }

        return $this->archived_at->copy()->addYears($this->retention_years)->toDateString();
    }

    public function box(): BelongsTo
    {
        return $this->belongsTo(Box::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * «12-3» для одного тома, «12-3, т. 2» — для многотомного.
     */
    public function getDisplayNumberAttribute(): string
    {
        if ($this->volume_no <= 1) {
            return $this->case_number;
        }

        return $this->case_number.', т. '.$this->volume_no;
    }

    public function scopeOfCase(Builder $query, string $caseNumber): Builder
    {
        return $query->where('case_number', $caseNumber);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($term): void {
            $inner->where('case_number', 'like', "%{$term}%")
                ->orWhere('employee_fio', 'like', "%{$term}%");
        });
    }

    /**
     * Дела «без места» — коробка не назначена.
     */
    public function scopeWithoutPlace(Builder $query): Builder
    {
        return $query->whereNull('box_id');
    }

    /**
     * Дела «на полу» — их коробка переведена в статус on_floor.
     */
    public function scopeOnFloor(Builder $query): Builder
    {
        return $query->whereHas('box', fn (Builder $box) => $box->where('status', 'on_floor'));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['case_number', 'volume_no', 'employee_fio', 'box_id', 'archived_at', 'retention_years', 'is_permanent', 'destroy_after', 'pages_count', 'status', 'notes'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('case');
    }

}
