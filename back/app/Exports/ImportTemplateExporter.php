<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Шаблон для импорта: шапка + две строки-примера.
 */
class ImportTemplateExporter
{
    public function download(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->fromArray([
            ['номер', 'ФИО', 'адрес', 'том', 'дата архивации', 'срок', 'страниц', 'коробка'],
            ['12-3', 'Иванов Иван Иванович', 'ул. Ленина, д. 1, кв. 2', 1, '01.03.2018', 10, 120, 'A-1-01'],
            ['12-3', 'Иванов Иван Иванович', 'ул. Ленина, д. 1, кв. 2', 2, '01.03.2018', 10, 90, 'A-1-02'],
        ], null, 'A1');

        $sheet->getStyle('A1:H1')->getFont()->setBold(true);

        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'shablon-importa-del.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Тот же шаблон в Word: таблица с шапкой и двумя строками-примерами.
     */
    public function word(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection(['orientation' => 'landscape']);

        $section->addText('Шаблон импорта личных дел', ['bold' => true, 'size' => 14]);
        $section->addText('Колонки: номер, ФИО, адрес — обязательные. Остальные можно оставить пустыми.');
        $section->addTextBreak(1);

        $table = $section->addTable(['borderSize' => 4, 'borderColor' => '999999', 'cellMargin' => 60]);

        $table->addRow();
        foreach (['номер', 'ФИО', 'адрес', 'том', 'дата архивации', 'срок', 'страниц', 'коробка'] as $column) {
            $table->addCell(null, ['bgColor' => 'EEF2F7'])->addText($column, ['bold' => true, 'size' => 9]);
        }

        foreach ([
            ['12-3', 'Иванов Иван Иванович', 'ул. Ленина, д. 1, кв. 2', '1', '01.03.2018', '10', '120', 'A-1-01'],
            ['12-3', 'Иванов Иван Иванович', 'ул. Ленина, д. 1, кв. 2', '2', '01.03.2018', '10', '90', 'A-1-02'],
        ] as $row) {
            $table->addRow();
            foreach ($row as $value) {
                $table->addCell()->addText($value, ['size' => 9]);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'tmpl-').'.docx';
        WordIOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return response()->download($path, 'shablon-importa-del.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

}
