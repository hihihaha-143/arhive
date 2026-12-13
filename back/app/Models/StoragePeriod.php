<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['years', 'label', 'is_permanent', 'sort_order'])]
class StoragePeriod extends Model
{
    protected function casts(): array
    {
        return [
            'years' => 'integer',
            'is_permanent' => 'boolean',
        ];
    }
}
