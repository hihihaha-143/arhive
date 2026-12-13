<?php

namespace Tests\Feature;

use App\Models\ArchiveCase;
use App\Models\Box;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportTest extends TestCase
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
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function xlsx(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'cases.xlsx', null, null, true);
    }

    /**
     * Word-файл: таблица или строки через «|».
     *
     * @param  array<int, array<int, string>>  $rows
     */
    private function docx(array $rows): UploadedFile
    {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $section = $phpWord->addSection();

        $table = $section->addTable(['borderSize' => 4, 'borderColor' => '999999']);

        foreach ($rows as $row) {
            $table->addRow();
            foreach ($row as $value) {
                $table->addCell()->addText((string) $value);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'imp-docx').'.docx';
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return new UploadedFile($path, 'cases.docx', null, null, true);
    }

    private function defaults(array $overrides = []): array
    {
        return [
            'archived_at' => '2019-01-01',
            'retention_years' => 10,
            'is_permanent' => false,
            'box_id' => $this->box->id,
            ...$overrides,
        ];
    }

    public function test_import_creates_cases_with_defaults(): void
    {
        $file = $this->xlsx([
            ['номер', 'ФИО', 'адрес'],
            ['12-3', 'Иванов Иван Иванович', 'ул. Ленина, 1'],
            ['7-8', 'Петрова Мария Сергеевна', 'ул. Мира, 2'],
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/cases/import', [...$this->defaults(), 'file' => $file])
            ->assertRedirect(route('admin.cases.import'))
            ->assertSessionHas('import_report', fn (array $report): bool => $report['created'] === 2 && count($report['errors']) === 0);

        $this->assertSame(2, ArchiveCase::count());
        $case = ArchiveCase::where('case_number', '12-3')->firstOrFail();
        $this->assertSame('2019-01-01', $case->archived_at->toDateString());
        $this->assertSame('2029-01-01', $case->destroy_after->toDateString());
        $this->assertSame($this->box->id, $case->box_id);
    }

    public function test_repeated_import_updates_instead_of_duplicating(): void
    {
        $first = $this->xlsx([
            ['номер', 'ФИО', 'адрес'],
            ['12-3', 'Иванов Иван Иванович', 'ул. Ленина, 1'],
        ]);

        $this->actingAs($this->admin)->post('/admin/cases/import', [...$this->defaults(), 'file' => $first]);
        $this->assertSame(1, ArchiveCase::count());

        $second = $this->xlsx([
            ['номер', 'ФИО', 'адрес', 'том'],
            ['12-3', 'Иванов Иван Петрович', 'ул. Ленина, 1', 1],
        ]);

        $this->actingAs($this->admin)->post('/admin/cases/import', [...$this->defaults(), 'file' => $second]);

        $this->assertSame(1, ArchiveCase::count());
        $this->assertSame('Иванов Иван Петрович', ArchiveCase::firstOrFail()->employee_fio);
    }

    public function test_volume_column_is_optional_and_defaults_to_one(): void
    {
        $file = $this->xlsx([
            ['номер', 'ФИО', 'адрес', 'том'],
            ['5-5', 'Сидоров С.С.', 'адрес', ''],
            ['5-5', 'Сидоров С.С.', 'адрес', 2],
        ]);

        $this->actingAs($this->admin)->post('/admin/cases/import', [...$this->defaults(), 'file' => $file]);

        $this->assertSame([1, 2], ArchiveCase::orderBy('volume_no')->pluck('volume_no')->all());
    }

    public function test_import_reports_row_errors_and_imports_valid_rows(): void
    {
        $file = $this->xlsx([
            ['номер', 'ФИО', 'адрес', 'коробка'],
            ['1-1', 'Иванов И.И.', 'адрес', 'A-1-01'],
            ['2-2', '', 'адрес', ''],
            ['3-3', 'Петров П.П.', 'адрес', 'НЕТ-ТАКОЙ'],
        ]);

        $response = $this->actingAs($this->admin)->post('/admin/cases/import', [...$this->defaults(), 'file' => $file]);

        $report = session('import_report');
        $this->assertSame(1, $report['created']);
        $this->assertCount(2, $report['errors']);
        $this->assertSame(3, $report['errors'][0]['row']);
        $this->assertStringContainsString('не найдена', $report['errors'][1]['message']);
        $this->assertTrue(ArchiveCase::where('case_number', '1-1')->exists());
    }

    public function test_permanent_default_clears_retention(): void
    {
        $file = $this->xlsx([
            ['номер', 'ФИО'],
            ['9-9', 'Иванов И.И.'],
        ]);

        $this->actingAs($this->admin)->post('/admin/cases/import', [
            ...$this->defaults(['is_permanent' => true, 'retention_years' => null]),
            'file' => $file,
        ]);

        $case = ArchiveCase::where('case_number', '9-9')->firstOrFail();
        $this->assertNull($case->destroy_after);
        $this->assertTrue($case->is_permanent);
    }

    public function test_import_from_word_table(): void
    {
        $file = $this->docx([
            ['номер', 'ФИО', 'адрес', 'том'],
            ['55-1', 'Иванов Иван Иванович', 'ул. Ленина, 1', '1'],
            ['55-1', 'Иванов Иван Иванович', 'ул. Ленина, 1', '2'],
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/cases/import', [...$this->defaults(), 'file' => $file])
            ->assertRedirect();

        $this->assertSame(2, ArchiveCase::where('case_number', '55-1')->count());
        $this->assertSame([1, 2], ArchiveCase::where('case_number', '55-1')->orderBy('volume_no')->pluck('volume_no')->all());
    }

    public function test_import_from_word_pipe_lines(): void
    {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $section = $phpWord->addSection();
        $section->addText('номер | ФИО | адрес');
        $section->addText('66-2 | Петров Пётр Петрович | ул. Мира, 7');

        $path = tempnam(sys_get_temp_dir(), 'imp-lines').'.docx';
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        $this->actingAs($this->admin)->post('/admin/cases/import', [
            ...$this->defaults(),
            'file' => new UploadedFile($path, 'lines.docx', null, null, true),
        ]);

        $case = ArchiveCase::where('case_number', '66-2')->firstOrFail();
        $this->assertSame('Петров Пётр Петрович', $case->employee_fio);
        $this->assertSame('ул. Мира, 7', $case->employee_address);
    }

    public function test_word_without_table_reports_error(): void
    {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->addSection()->addText('Просто текст без структуры');

        $path = tempnam(sys_get_temp_dir(), 'imp-empty').'.docx';
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        $response = $this->actingAs($this->admin)->post('/admin/cases/import', [
            ...$this->defaults(),
            'file' => new UploadedFile($path, 'empty.docx', null, null, true),
        ]);

        $response->assertSessionHas('import_report', fn (array $report): bool => count($report['errors']) === 1
            && str_contains($report['errors'][0]['message'], 'ни таблицы'));
        $this->assertSame(0, ArchiveCase::count());
    }

    public function test_word_template_download(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/cases/import/template?format=docx');

        $response->assertOk();
        $this->assertStringContainsString(
            'wordprocessingml',
            (string) $response->headers->get('Content-Type'),
        );
    }

    public function test_template_download_is_xlsx(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/cases/import/template');

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $response->headers->get('Content-Type'));
    }

    public function test_import_page_renders(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/cases/import')
            ->assertOk()
            ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
                ->component('Admin/Cases/Import')
                ->has('boxes')
                ->has('periods'));
    }
}
