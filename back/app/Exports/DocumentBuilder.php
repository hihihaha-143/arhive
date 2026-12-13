<?php

namespace App\Exports;

use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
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
 * Общий построитель табличных документов: описи, списки, отчёты.
 * Шапка с организацией, датой и ответственным — во всех форматах (I6).
 */
class DocumentBuilder
{
    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    public function xlsx(string $title, array $columns, array $rows, array $meta, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($title, $columns, $rows, $meta): void {
            (new Xlsx($this->makeXlsx($title, $columns, $rows, $meta)))->save('php://output');
        }, $filename.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    public function docx(string $title, array $columns, array $rows, array $meta, string $filename): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'doc-').'.docx';
        $this->writeDocx($path, $title, $columns, $rows, $meta);

        return response()->download($path, $filename.'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    public function pdf(string $title, array $columns, array $rows, array $meta, string $filename): Response
    {
        return Pdf::loadView('exports.table', [
            'header' => Setting::documentHeader(),
            'logo' => Setting::logoDataUri(),
            'title' => $title,
            'meta' => $meta,
            'columns' => $columns,
            'rows' => $rows,
        ])->setPaper('a4', 'landscape')->download($filename.'.pdf');
    }

    /**
     * Запись документа в файл — для очереди выгрузок (I7).
     *
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    public function write(string $format, string $path, string $title, array $columns, array $rows, array $meta): void
    {
        match ($format) {
            'docx' => $this->writeDocx($path, $title, $columns, $rows, $meta),
            'pdf' => $this->writePdf($path, $title, $columns, $rows, $meta),
            default => $this->writeXlsx($path, $title, $columns, $rows, $meta),
        };
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    public function writeXlsx(string $path, string $title, array $columns, array $rows, array $meta): void
    {
        (new Xlsx($this->makeXlsx($title, $columns, $rows, $meta)))->save($path);
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    public function writeDocx(string $path, string $title, array $columns, array $rows, array $meta): void
    {
        WordIOFactory::createWriter($this->makeDocx($title, $columns, $rows, $meta), 'Word2007')->save($path);
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    public function writePdf(string $path, string $title, array $columns, array $rows, array $meta): void
    {
        Pdf::loadView('exports.table', [
            'header' => Setting::documentHeader(),
            'logo' => Setting::logoDataUri(),
            'title' => $title,
            'meta' => $meta,
            'columns' => $columns,
            'rows' => $rows,
        ])->setPaper('a4', 'landscape')->save($path);
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    private function makeXlsx(string $title, array $columns, array $rows, array $meta): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lastColumn = $this->columnLetter(count($columns));
        $header = Setting::documentHeader();

        $sheet->setCellValue('A1', $header['org_name']);
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', $title);
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A3', implode(' · ', $meta));
        $sheet->mergeCells("A3:{$lastColumn}3");
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->fromArray($columns, null, 'A5');
        $sheet->getStyle("A5:{$lastColumn}5")->getFont()->setBold(true);

        $row = 6;
        foreach ($rows as $values) {
            $sheet->fromArray($values, null, 'A'.$row);
            $row++;
        }

        $lastRow = max($row - 1, 5);
        $sheet->getStyle("A5:{$lastColumn}{$lastRow}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', $lastColumn) as $letter) {
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }

        $sheet->setCellValue('A'.($lastRow + 2), 'Ответственный: '.($header['responsible'] ?: '________________'));
        $sheet->mergeCells('A'.($lastRow + 2).':'.$lastColumn.($lastRow + 2));

        return $spreadsheet;
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $meta
     */
    private function makeDocx(string $title, array $columns, array $rows, array $meta): PhpWord
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection(['orientation' => 'landscape', 'marginLeft' => 700, 'marginRight' => 700]);
        $header = Setting::documentHeader();

        $section->addText($header['org_name'], ['bold' => true, 'size' => 14], ['alignment' => Jc::CENTER]);
        $section->addText($title, ['bold' => true, 'size' => 12], ['alignment' => Jc::CENTER]);
        $section->addText(implode(' · ', $meta), [], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $table = $section->addTable(['borderSize' => 4, 'borderColor' => '999999', 'cellMargin' => 60]);

        $table->addRow();
        foreach ($columns as $column) {
            $table->addCell(null, ['bgColor' => 'EEF2F7'])->addText($column, ['bold' => true, 'size' => 8]);
        }

        foreach ($rows as $values) {
            $table->addRow();
            foreach ($values as $value) {
                $table->addCell()->addText((string) $value, ['size' => 8]);
            }
        }

        $section->addTextBreak(1);
        $section->addText('Ответственный: '.($header['responsible'] ?: '________________'));

        return $phpWord;
    }

    private function columnLetter(int $count): string
    {
        $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

        return $count <= 26 ? $letters[$count - 1] : 'Z';
    }
}
