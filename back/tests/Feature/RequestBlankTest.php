<?php

namespace Tests\Feature;

use App\Models\ArchiveRequest;
use App\Models\Department;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestBlankTest extends TestCase
{
    use RefreshDatabase;

    private function makeRequest(): ArchiveRequest
    {
        $department = Department::create(['name' => 'Отдел кадров']);

        return ArchiveRequest::create([
            'applicant_lastname' => 'Иванов Иван Иванович',
            'department_id' => $department->id,
            'case_description' => 'Дело 12-3',
            'case_number' => '12-3',
            'reason' => 'Для суда',
            'needed_until' => '2027-01-15',
            'status' => 'new',
        ]);
    }

    private function docxText(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'blank').'.docx';
        file_put_contents($path, $content);

        $zip = new \ZipArchive();
        $zip->open($path);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($path);

        return trim(preg_replace('/\s+/', ' ', strip_tags((string) $xml)));
    }

    public function test_filled_blank_docx_contains_request_data(): void
    {
        $request = $this->makeRequest();

        $response = $this->get("/r/{$request->public_token}/blank?format=docx");

        $response->assertOk();
        $this->assertStringContainsString('wordprocessingml', (string) $response->headers->get('Content-Type'));

        $text = $this->docxText($response->getFile()->getContent());

        $this->assertStringContainsString('Заявка на выдачу личного дела', $text);
        $this->assertStringContainsString($request->request_number, $text);
        $this->assertStringContainsString('Иванов Иван Иванович', $text);
        $this->assertStringContainsString('Дело 12-3', $text);
        $this->assertStringContainsString('15.01.2027', $text);
        $this->assertStringContainsString('Отдел кадров', $text);
    }

    public function test_filled_blank_pdf_is_pdf(): void
    {
        $request = $this->makeRequest();

        $response = $this->get("/r/{$request->public_token}/blank?format=pdf");

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    public function test_empty_template_docx_is_blank(): void
    {
        $response = $this->get('/blank?format=docx');

        $response->assertOk();

        $text = $this->docxText($response->getFile()->getContent());

        $this->assertStringContainsString('Заявка на выдачу личного дела', $text);
        $this->assertStringContainsString('_______________________', $text);
        $this->assertStringNotContainsString('З-2026', $text);
    }

    public function test_empty_template_pdf_is_pdf(): void
    {
        $response = $this->get('/blank?format=pdf');

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_blank_for_unknown_token_is_not_found(): void
    {
        $this->get('/r/11111111-1111-4111-8111-111111111111/blank?format=docx')->assertNotFound();
    }

    public function test_default_format_is_docx(): void
    {
        $request = $this->makeRequest();

        $response = $this->get("/r/{$request->public_token}/blank");

        $response->assertOk();
        $this->assertStringContainsString('wordprocessingml', (string) $response->headers->get('Content-Type'));
    }
}
