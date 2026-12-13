<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\ArchiveRequest;
use App\Models\Box;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Box $box;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\StorageSeeder::class);
        $this->seed(\Database\Seeders\SettingsSeeder::class);
        \App\Models\Setting::set(\App\Models\Setting::ORG_NAME, 'Тестовая организация');
        \App\Models\Setting::set(\App\Models\Setting::ORG_RESPONSIBLE, 'Иванов А. А.');

        $this->admin = User::create([
            'name' => 'Администратор', 'login' => 'admin', 'password' => 'secret123',
            'is_admin' => true, 'is_active' => true,
        ]);

        $this->box = Box::create([
            'shelf_id' => Shelf::firstOrFail()->id, 'code' => 'A-1-01',
            'position' => 1, 'capacity_pages' => 1000, 'status' => 'in_use',
        ]);

        ArchiveCase::create([
            'case_number' => '12-3', 'volume_no' => 1, 'employee_fio' => 'Иванов Иван Иванович',
            'box_id' => $this->box->id, 'archived_at' => '2018-03-01', 'retention_years' => 10,
            'pages_count' => 120, 'status' => 'active',
        ]);
    }

    private function sheet(string $content)
    {
        $path = tempnam(sys_get_temp_dir(), 'rep').'.xlsx';
        file_put_contents($path, $content);
        $sheet = IOFactory::load($path)->getActiveSheet();
        @unlink($path);

        return $sheet;
    }

    public function test_reports_page_renders(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/reports')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Index')
                ->has('boxes')
                ->has('years')
                ->where('stats.cases', 1));
    }

    public function test_full_inventory_contains_header_and_rows(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/reports/inventory?format=xlsx');

        $response->assertOk();
        $sheet = $this->sheet($response->streamedContent());

        $this->assertSame('Тестовая организация', $sheet->getCell('A1')->getValue());
        $this->assertSame('Полная опись по архиву', $sheet->getCell('A2')->getValue());
        $this->assertSame('Стеллаж', $sheet->getCell('B5')->getValue());
        $this->assertSame('A', $sheet->getCell('B6')->getValue());
        $this->assertSame('A-1-01', $sheet->getCell('D6')->getValue());
        $this->assertSame('12-3', $sheet->getCell('E6')->getValue());
    }

    public function test_full_inventory_works_in_three_formats(): void
    {
        foreach (['xlsx' => 'spreadsheetml', 'docx' => 'wordprocessingml', 'pdf' => 'application/pdf'] as $format => $type) {
            $response = $this->actingAs($this->admin)->get("/admin/reports/inventory?format={$format}");
            $response->assertOk();
            $this->assertStringContainsString($type, (string) $response->headers->get('Content-Type'));
        }
    }

    public function test_box_inventory_contains_box_code_and_cases(): void
    {
        $response = $this->actingAs($this->admin)->get("/admin/reports/box?box_id={$this->box->id}&format=xlsx");

        $response->assertOk();
        $sheet = $this->sheet($response->streamedContent());

        $this->assertSame('Опись коробки A-1-01', $sheet->getCell('A2')->getValue());
        $this->assertSame('12-3', $sheet->getCell('B6')->getValue());
    }

    public function test_destruction_report_by_year(): void
    {
        $this->assertSame(0, ArchiveCase::whereDate('destroy_after', '<=', now()->setDate(now()->year, 12, 31))->count() === 0 ? 0 : 1);

        $response = $this->actingAs($this->admin)->get('/admin/reports/destruction?year=2028&format=xlsx');

        $response->assertOk();
        $sheet = $this->sheet($response->streamedContent());
        $this->assertStringContainsString('2028', (string) $sheet->getCell('A2')->getValue());
    }

    public function test_expiring_report_filters_by_months(): void
    {
        ArchiveCase::create([
            'case_number' => '13-1', 'volume_no' => 1, 'employee_fio' => 'Скоро Истекает',
            'box_id' => $this->box->id, 'archived_at' => now()->subYears(5)->toDateString(),
            'retention_years' => 5, 'pages_count' => 50, 'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/reports/expiring?months=12&format=xlsx');

        $response->assertOk();
        $sheet = $this->sheet($response->streamedContent());

        $this->assertStringContainsString('12 мес', (string) $sheet->getCell('A2')->getValue());
        $this->assertSame('13-1', $sheet->getCell('B6')->getValue());
    }

    public function test_requests_report_by_period(): void
    {
        ArchiveRequest::create([
            'applicant_lastname' => 'Петрова Мария', 'case_description' => 'Дело 1',
            'status' => 'ready',
        ]);

        ArchiveRequest::create([
            'applicant_lastname' => 'Старая Заявка', 'case_description' => 'Дело 2', 'status' => 'closed',
        ])->forceFill(['created_at' => now()->subDays(60)])->save();

        $from = now()->subDays(7)->toDateString();

        $response = $this->actingAs($this->admin)->get("/admin/reports/requests?date_from={$from}&format=xlsx");

        $response->assertOk();
        $sheet = $this->sheet($response->streamedContent());

        $this->assertSame('Петрова Мария', $sheet->getCell('D6')->getValue());
        $this->assertNull($sheet->getCell('D7')->getValue() ?: null);
    }
}
