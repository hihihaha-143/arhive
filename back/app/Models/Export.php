<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'type', 'format', 'params', 'file_path', 'status', 'error'])]
class Export extends Model
{
    public const STATUSES = [
        'pending' => 'В очереди',
        'processing' => 'Готовится',
        'ready' => 'Готово',
        'failed' => 'Ошибка',
    ];

    protected function casts(): array
    {
        return [
            'params' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
