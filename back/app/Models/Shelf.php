<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['rack_id', 'level', 'code'])]
class Shelf extends Model
{
    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class);
    }

    public function boxes(): HasMany
    {
        return $this->hasMany(Box::class)->orderBy('position');
    }
}
