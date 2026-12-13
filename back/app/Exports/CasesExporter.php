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
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Выгрузка выбранных дел в Excel / Word / PDF с шапкой организации.
 */
class CasesExporter
{
    public const COLUMNS = [
        '№', 'Номер дела', 'Том', 'ФИО', 'Адрес', 'Дата архив.', 'Срок',
        'Уничтожить после', 'Стр.', 'Место', 'Основание срока',
    ];

    /** @param Collection<int, ArchiveCase> $cases */
    public function __construct(private readonly Collection $cases) {}

    public function xlsx(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColumn = 'K';

        $header = Setting::documentHeader();

        $sheet->setCellValue('A1', $header['org_name']);
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'Опись дел архива');
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A3', 'Дата: '.$header['date'].' · дел: '.$this->cases->count());
        $sheet->mergeCells("A3:{$lastColumn}3");
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->fromArray(self::COLUMNS, null, 'A5');
        $sheet->getStyle("A5:{$lastColumn}5")->getFont()->setBold(true);
        $sheet->getStyle("A5:{$lastColumn}5")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('EEF2F7');

        $row = 6;
        foreach ($this->cases as $index => $case) {
            $sheet->fromArray($this->rowValues($case, $index + 1), null, 'A'.$row);
            $row++;
        }

        $lastRow = $row - 1;
        $sheet->getStyle("A5:{$lastColumn}{$lastRow}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A5:{$lastColumn}{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->setCellValue('A'.($lastRow + 2), 'Ответственный: '.($header['responsible'] ?: '________________'));
        $sheet->mergeCells('A'.($lastRow + 2).':'.$lastColumn.($lastRow + 2));

        $filename = 'opisi-del-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function docx(): BinaryFileResponse
    {
        $header = Setting::documentHeader();
        $phpWord = new PhpWord();
        $section = $phpWord->addSection(['orientation' => 'landscape', 'marginLeft' => 700, 'marginRight' => 700]);

        $section->addText($header['org_name'], ['bold' => true, 'size' => 14], ['alignment' => Jc::CENTER]);
        $section->addText('Опись дел архива', ['bold' => true, 'size' => 12], ['alignment' => Jc::CENTER]);
        $section->addText('Дата: '.$header['date'].' · дел: '.$this->cases->count(), [], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $table = $section->addTable([
            'borderSize' => 4,
            'borderColor' => '999999',
            'cellMargin' => 60,
            'width' => 100 * 50,
        ]);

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

        $path = tempnam(sys_get_temp_dir(), 'cases-').'.docx';
        WordIOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return response()->download($path, 'opisi-del-'.now()->format('Y-m-d').'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    public function pdf(): \Illuminate\Http\Response
    {
        $header = Setting::documentHeader();

        return Pdf::loadView('exports.cases', [
            'header' => $header,
            'columns' => self::COLUMNS,
            'rows' => $this->cases->map(fn (ArchiveCase $case, int $index): array => $this->rowValues($case, $index + 1))->all(),
        ])
            ->setPaper('a4', 'landscape')
            ->download('opisi-del-'.now()->format('Y-m-d').'.pdf');
    }

    /**
     * @return array<int, string|int|null>
     */
    private function rowValues(ArchiveCase $case, int $index): array
    {
        return [
            $index,
            $case->case_number,
            $case->volume_no,
            $case->employee_fio,
            $case->employee_address,
            $case->archived_at?->format('d.m.Y'),
            $case->is_permanent ? 'постоянно' : $case->retention_years,
            $case->destroy_after?->format('d.m.Y'),
            $case->pages_count,
            $this->placeLabel($case),
            $case->retention_basis,
        ];
    }

    private function placeLabel(ArchiveCase $case): string
    {
        if (! $case->box) {
            return 'без места';
        }

        if ($case->box->status === 'on_floor') {
            return 'на полу';
        }

        return $case->box->code;
    }
}
