<?php

namespace Database\Seeders;

use App\Models\Rack;
use App\Models\Shelf;
use Illuminate\Database\Seeder;

class StorageSeeder extends Seeder
{
    /** 8 стеллажей × 4 полки (ТЗ §2.1, паспорт проекта). */
    private const RACK_CODES = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

    private const SHELVES_PER_RACK = 4;

    public function run(): void
    {
        foreach (self::RACK_CODES as $index => $code) {
            $rack = Rack::updateOrCreate(
                ['code' => $code],
                ['name' => 'Стеллаж '.$code, 'sort_order' => $index + 1],
            );

            for ($level = 1; $level <= self::SHELVES_PER_RACK; $level++) {
                Shelf::updateOrCreate(
                    ['rack_id' => $rack->id, 'level' => $level],
                    ['code' => $code.'-'.$level],
                );
            }
        }
    }
}
