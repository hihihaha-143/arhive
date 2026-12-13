<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'case_id', 'request_id', 'issued_to', 'issued_department',
    'issued_at', 'due_at', 'returned_at', 'issued_by', 'note',
])]
class CaseLoan extends Model
{
    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'due_at' => 'date',
            'returned_at' => 'date',
        ];
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(ArchiveCase::class, 'case_id');
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ArchiveRequest::class, 'request_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** Открытая выдача — запись без даты возврата. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('returned_at');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->open()->whereNotNull('due_at')->whereDate('due_at', '<', now());
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->returned_at === null;
    }

    /** Сколько дней просрочено (0 — не просрочено). */
    public function getDaysOverdueAttribute(): int
    {
        if ($this->returned_at !== null || ! $this->due_at || ! $this->due_at->isPast()) {
            return 0;
        }

        return (int) $this->due_at->diffInDays(now());
    }
}
