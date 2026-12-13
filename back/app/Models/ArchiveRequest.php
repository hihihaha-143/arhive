<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'request_number', 'public_token', 'applicant_lastname', 'department_id',
    'case_description', 'case_number', 'volume_no', 'reason', 'needed_until',
    'status', 'admin_comment', 'approval_document_path', 'approval_document_name', 'ip_address', 'user_agent',
])]
class ArchiveRequest extends Model
{
    use LogsActivity;

    use SoftDeletes;

    public const STATUSES = [
        'new' => 'Новая',
        'in_progress' => 'В работе',
        'found' => 'Найдена',
        'ready' => 'Готова к выдаче',
        'issued' => 'Выдана',
        'rejected' => 'Отклонена',
        'closed' => 'Закрыта',
    ];

    protected function casts(): array
    {
        return [
            'needed_until' => 'date',
            'volume_no' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $request): void {
            $request->public_token ??= (string) Str::uuid();
            $request->request_number ??= static::nextNumber();
        });
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Номер заявки формата З-2026-0001. Уникальный индекс защищает от гонки.
     */
    public static function nextNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = sprintf('З-%d-', $year);

        $last = static::withTrashed()
            ->where('request_number', 'like', $prefix.'%')
            ->orderByDesc('request_number')
            ->value('request_number');

        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'admin_comment', 'case_number', 'volume_no', 'applicant_lastname', 'department_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('request');
    }

}
