<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'sort_order'])]
class Rack extends Model
{
    public function shelves(): HasMany
    {
        return $this->hasMany(Shelf::class)->orderBy('level');
    }
}
