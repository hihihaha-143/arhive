<?php

namespace App\Exports;

use App\Models\ArchiveCase;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Список дел, подлежащих уничтожению в указанном году.
 */
class DestructionExporter
{
    public const COLUMNS = [
        '№', 'Номер дела', 'Том', 'ФИО', 'Дата архив.', 'Срок',
        'Уничтожить после', 'Просрочено, дней', 'Стр.', 'Место',
    ];

    /** @param Collection<int, ArchiveCase> $cases */
    public function __construct(private readonly Collection $cases, private readonly int $year) {}

    public function xlsx(): StreamedResponse
    {
        $sheet = (new Spreadsheet())->getActiveSheet();
        $lastColumn = 'J';
        $header = Setting::documentHeader();
        $title = $this->title();

        $sheet->setCellValue('A1', $header['org_name']);
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', $title);
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A3', 'Дата: '.$header['date'].' · записей: '.$this->cases->count());
        $sheet->mergeCells("A3:{$lastColumn}3");
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->fromArray(self::COLUMNS, null, 'A5');
        $sheet->getStyle("A5:{$lastColumn}5")->getFont()->setBold(true);

        $row = 6;
        foreach ($this->cases as $index => $case) {
            $sheet->fromArray($this->rowValues($case, $index + 1), null, 'A'.$row);
            $row++;
        }

        $lastRow = $row - 1;
        $sheet->getStyle("A5:{$lastColumn}{$lastRow}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->setCellValue('A'.($lastRow + 2), 'Ответственный: '.($header['responsible'] ?: '________________'));
        $sheet->mergeCells('A'.($lastRow + 2).':'.$lastColumn.($lastRow + 2));

        return response()->streamDownload(function () use ($sheet): void {
            (new Xlsx($sheet->getParent()))->save('php://output');
        }, 'k-unichtozheniyu-'.$this->year.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function docx(): BinaryFileResponse
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection(['orientation' => 'landscape', 'marginLeft' => 700, 'marginRight' => 700]);
        $header = Setting::documentHeader();

        $section->addText($header['org_name'], ['bold' => true, 'size' => 14], ['alignment' => Jc::CENTER]);
        $section->addText($this->title(), ['bold' => true, 'size' => 12], ['alignment' => Jc::CENTER]);
        $section->addText('Дата: '.$header['date'].' · записей: '.$this->cases->count(), [], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $table = $section->addTable(['borderSize' => 4, 'borderColor' => '999999', 'cellMargin' => 60]);

        $table->addRow();
        foreach (self::COLUMNS as $column) {
            $table->addCell(null, ['bgColor' => 'EEF2F7'])->addText($column, ['bold' => true, 'size' => 8]);
        }

        foreach ($this->cases as $index => $case) {
            $table->addRow();
            foreach ($this->rowValues($case, $index + 1) as $value) {
                $table->addCell()->addText((string) $value, ['size' => 8]);
            }
        }

        $section->addTextBreak(1);
        $section->addText('Ответственный: '.($header['responsible'] ?: '________________'));

        $path = tempnam(sys_get_temp_dir(), 'destroy-').'.docx';
        WordIOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return response()->download($path, 'k-unichtozheniyu-'.$this->year.'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    public function pdf(): Response
    {
        $header = Setting::documentHeader();

        return Pdf::loadView('exports.destruction', [
            'header' => $header,
            'title' => $this->title(),
            'columns' => self::COLUMNS,
            'rows' => $this->cases->map(fn (ArchiveCase $case, int $index): array => $this->rowValues($case, $index + 1))->all(),
        ])->setPaper('a4', 'landscape')->download('k-unichtozheniyu-'.$this->year.'.pdf');
    }

    private function title(): string
    {
        return 'Список дел, подлежащих уничтожению в '.$this->year.' году';
    }

    /**
     * @return array<int, string|int|null>
     */
    private function rowValues(ArchiveCase $case, int $index): array
    {
        $overdue = $case->destroy_after && $case->destroy_after->isPast()
            ? $case->destroy_after->diffInDays(now())
            : 0;

        return [
            $index,
            $case->case_number,
            $case->volume_no,
            $case->employee_fio,
            $case->archived_at?->format('d.m.Y'),
            $case->is_permanent ? 'постоянно' : $case->retention_years,
            $case->destroy_after?->format('d.m.Y'),
            $overdue,
            $case->pages_count,
            $case->box?->code ?? 'без места',
        ];
    }
}
