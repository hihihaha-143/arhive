<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\Box;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ArchiveCase $case;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\StorageSeeder::class);

        $this->admin = User::create([
            'name' => 'Администратор', 'login' => 'admin', 'password' => 'secret123',
            'is_admin' => true, 'is_active' => true,
        ]);

        $box = Box::create([
            'shelf_id' => Shelf::firstOrFail()->id, 'code' => 'A-1-01',
            'position' => 1, 'capacity_pages' => 1000, 'status' => 'in_use',
        ]);

        $this->case = ArchiveCase::create([
            'case_number' => '12-3', 'volume_no' => 1, 'employee_fio' => 'Иванов Иван Иванович',
            'box_id' => $box->id, 'archived_at' => '2018-03-01', 'retention_years' => 10,
            'pages_count' => 120, 'status' => 'active',
        ]);

        \App\Models\Setting::set(\App\Models\Setting::ORG_NAME, 'Управление социальной защиты');
        \App\Models\Setting::set(\App\Models\Setting::ORG_RESPONSIBLE, 'Иванова А. П.');
    }

    public function test_excel_export_has_header_and_rows(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/cases/export', [
            'ids' => [$this->case->id],
            'format' => 'xlsx',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $response->headers->get('Content-Type'));

        $path = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
        file_put_contents($path, $response->streamedContent());

        $sheet = IOFactory::load($path)->getActiveSheet();

        $this->assertSame('Управление социальной защиты', $sheet->getCell('A1')->getValue());
        $this->assertSame('Опись дел архива', $sheet->getCell('A2')->getValue());
        $this->assertSame('№', $sheet->getCell('A5')->getValue());
        $this->assertSame('12-3', $sheet->getCell('B6')->getValue());
        $this->assertSame('Иванов Иван Иванович', $sheet->getCell('D6')->getValue());
        $this->assertSame('01.03.2028', $sheet->getCell('H6')->getValue());

        @unlink($path);
    }

    public function test_word_export_is_a_docx(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/cases/export', [
            'ids' => [$this->case->id],
            'format' => 'docx',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('wordprocessingml', (string) $response->headers->get('Content-Type'));
        $this->assertGreaterThan(2000, $response->getFile()->getSize());
    }

    public function test_pdf_export_is_a_pdf(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/cases/export', [
            'ids' => [$this->case->id],
            'format' => 'pdf',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_export_requires_selection(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/cases/export', ['ids' => [], 'format' => 'xlsx'])
            ->assertSessionHasErrors('ids');
    }

    public function test_export_rejects_unknown_format(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/cases/export', ['ids' => [$this->case->id], 'format' => 'rtf'])
            ->assertSessionHasErrors('format');
    }
}
