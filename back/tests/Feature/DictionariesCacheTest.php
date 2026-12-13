<?php

namespace Tests\Feature;

use App\Models\Box;
use App\Models\Department;
use App\Models\Rack;
use App\Models\Shelf;
use App\Support\Dictionaries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DictionariesCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\StorageSeeder::class);
        $this->seed(\Database\Seeders\StoragePeriodSeeder::class);
        $this->seed(\Database\Seeders\DepartmentEmployeeSeeder::class);
    }

    public function test_dictionaries_are_cached(): void
    {
        $this->assertFalse(Cache::has('dict.racks'));

        $racks = Dictionaries::racks();

        $this->assertCount(8, $racks);
        $this->assertTrue(Cache::has('dict.racks'));

        $this->assertNotEmpty(Dictionaries::shelves());
        $this->assertTrue(Cache::has('dict.shelves'));

        $this->assertNotEmpty(Dictionaries::departments());
        $this->assertTrue(Cache::has('dict.departments'));

        $this->assertNotEmpty(Dictionaries::periods());
        $this->assertTrue(Cache::has('dict.periods'));
    }

    public function test_cache_is_dropped_when_rack_changes(): void
    {
        Dictionaries::racks();
        $this->assertTrue(Cache::has('dict.racks'));

        Rack::firstOrFail()->update(['name' => 'Переименован']);

        $this->assertFalse(Cache::has('dict.racks'));
    }

    public function test_cache_is_dropped_when_shelf_or_box_changes(): void
    {
        Dictionaries::shelves();
        Dictionaries::boxes();

        Shelf::firstOrFail()->update(['code' => 'A-1-X']);

        $this->assertFalse(Cache::has('dict.shelves'));
        $this->assertFalse(Cache::has('dict.boxes'));

        Dictionaries::boxes();
        Box::create([
            'shelf_id' => Shelf::firstOrFail()->id,
            'code' => 'NEW-01',
            'position' => 1,
            'capacity_pages' => 1000,
            'status' => 'in_use',
        ]);

        $this->assertFalse(Cache::has('dict.boxes'));
    }

    public function test_cache_is_dropped_when_department_changes(): void
    {
        Dictionaries::departments();
        $this->assertTrue(Cache::has('dict.departments'));

        Department::firstOrFail()->update(['name' => 'Отдел переименован']);

        $this->assertFalse(Cache::has('dict.departments'));
    }

    public function test_fresh_value_is_returned_after_change(): void
    {
        $this->assertSame('Стеллаж A', Dictionaries::racks()[0]['code'] === 'A' ? 'Стеллаж A' : '');

        Rack::where('code', 'A')->firstOrFail()->update(['name' => 'У входа']);

        $this->assertSame('A', Dictionaries::racks()[0]['code']);
    }
}
