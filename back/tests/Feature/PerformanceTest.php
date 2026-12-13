<?php

namespace Tests\Feature;

use App\Models\Box;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Нагрузочная проверка (M6): 4 000 дел, список, фильтрация и массовая операция.
 * Целевое время ответа — меньше 1,5 с (с запасом к заявленному < 1 с).
 */
class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Box $box;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\StorageSeeder::class);

        $this->admin = User::create([
            'name' => 'Администратор', 'login' => 'admin', 'password' => 'secret123',
            'is_admin' => true, 'is_active' => true,
        ]);

        $this->box = Box::create([
            'shelf_id' => Shelf::firstOrFail()->id, 'code' => 'A-1-01',
            'position' => 1, 'capacity_pages' => 1000, 'status' => 'in_use',
        ]);

        $this->seedCases(4000);
    }

    private function seedCases(int $count): void
    {
        $now = now()->toDateTimeString();
        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [
                'case_number' => 'L-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'volume_no' => 1,
                'employee_fio' => 'Иванов Иван Иванович '.($i % 50),
                'employee_address' => 'ул. Ленина, '.($i % 100),
                'box_id' => $this->box->id,
                'archived_at' => '2015-01-01',
                'retention_years' => 10,
                'is_permanent' => false,
                'destroy_after' => '2025-01-01',
                'pages_count' => 100 + ($i % 200),
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($rows) === 500) {
                DB::table('cases')->insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            DB::table('cases')->insert($rows);
        }
    }

    private function timed(callable $callback): float
    {
        $start = microtime(true);
        $callback();

        return (microtime(true) - $start) * 1000;
    }

    public function test_list_of_4000_cases_is_fast(): void
    {
        $this->assertSame(4000, DB::table('cases')->count());

        $ms = $this->timed(fn () => $this->actingAs($this->admin)->get('/admin/cases')->assertOk());

        fwrite(STDERR, sprintf("\nСписок 4000 дел: %.0f мс\n", $ms));
        $this->assertLessThan(1500, $ms, 'Список дел должен отвечать быстрее 1,5 с');
    }

    public function test_filtered_list_is_fast(): void
    {
        $ms = $this->timed(fn () => $this->actingAs($this->admin)
            ->get('/admin/cases?q=L-00123')
            ->assertOk());

        fwrite(STDERR, sprintf("Фильтр по номеру: %.0f мс\n", $ms));
        $this->assertLessThan(1500, $ms);
    }

    public function test_mass_operation_on_1000_cases_is_fast(): void
    {
        $ids = DB::table('cases')->limit(1000)->pluck('id')->all();

        $ms = $this->timed(fn () => $this->actingAs($this->admin)
            ->post('/admin/cases/bulk', [
                'ids' => $ids,
                'action' => 'status',
                'status' => 'on_request',
            ])
            ->assertRedirect());

        fwrite(STDERR, sprintf("Массовая операция 1000 дел: %.0f мс\n", $ms));
        $this->assertLessThan(3000, $ms);
        $this->assertSame(1000, DB::table('cases')->where('status', 'on_request')->count());
    }
}
