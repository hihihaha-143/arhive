<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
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
}
