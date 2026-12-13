<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        Setting::set(Setting::ORG_NAME, config('arhive.org_name') ?: 'Организация');
        Setting::set(Setting::ORG_RESPONSIBLE, config('arhive.org_responsible') ?: '');
    }
}
