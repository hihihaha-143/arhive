<?php

namespace Database\Seeders;

use App\Models\StoragePeriod;
use Illuminate\Database\Seeder;

class StoragePeriodSeeder extends Seeder
{
    private const PERIODS = [3, 5, 10, 15, 25, 50, 75];

    public function run(): void
    {
        $sort = 0;

        foreach (self::PERIODS as $years) {
            $label = match ($years) {
                3 => '3 года',
                5 => '5 лет',
                default => $years.' лет',
            };

            StoragePeriod::updateOrCreate(
                ['years' => $years, 'is_permanent' => false],
                ['label' => $label, 'sort_order' => $sort++],
            );
        }

        StoragePeriod::updateOrCreate(
            ['years' => null, 'is_permanent' => true],
            ['label' => 'Постоянно', 'sort_order' => $sort],
        );
    }
}
