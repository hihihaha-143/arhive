<?php

namespace App\Exports;

use App\Models\DestructionAct;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Печатная форма акта об уничтожении. Собирается ТОЛЬКО из снапшота,
 * поэтому последующие правки дел документ не меняют (H9).
 */
class DestructionActExporter
{
    public const COLUMNS = ['№', 'Номер дела', 'Том', 'ФИО', 'Дата архив.', 'Срок', 'Основание', 'Стр.'];

    public function docx(DestructionAct $act): BinaryFileResponse
    {
        $header = Setting::documentHeader();
        $items = $act->snapshot['items'] ?? [];

        $phpWord = new PhpWord();
        $section = $phpWord->addSection(['orientation' => 'landscape', 'marginLeft' => 800, 'marginRight' => 800]);

        $section->addText($header['org_name'], ['bold' => true, 'size' => 14], ['alignment' => Jc::CENTER]);
        $section->addText('Акт об уничтожении дел', ['bold' => true, 'size' => 13], ['alignment' => Jc::CENTER]);
        $section->addText(
            '№ '.$act->act_number.' от '.$act->act_date?->format('d.m.Y'),
            ['size' => 11],
            ['alignment' => Jc::CENTER],
        );
        $section->addTextBreak(1);

        $table = $section->addTable(['borderSize' => 4, 'borderColor' => '999999', 'cellMargin' => 60]);

        $table->addRow();
        foreach (self::COLUMNS as $column) {
            $table->addCell(null, ['bgColor' => 'EEF2F7'])->addText($column, ['bold' => true, 'size' => 8]);
        }

        foreach ($items as $index => $item) {
            $table->addRow();
            foreach ($this->rowValues($item, $index + 1) as $value) {
                $table->addCell()->addText((string) $value, ['size' => 8]);
            }
        }

        $section->addTextBreak(1);
        $section->addText('Всего уничтожено: '.count($items).' ед. хранения.', ['size' => 10]);
        $section->addTextBreak(1);
        $section->addText('Ответственный: '.($header['responsible'] ?: '________________'));
        $section->addText('Подпись: ______________    Дата: '.$header['date']);

        $path = tempnam(sys_get_temp_dir(), 'act-').'.docx';
        WordIOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return response()->download($path, 'akt-'.$act->act_number.'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    public function pdf(DestructionAct $act): Response
    {
        $header = Setting::documentHeader();
        $items = $act->snapshot['items'] ?? [];

        return Pdf::loadView('exports.destruction-act', [
            'header' => $header,
            'act' => $act,
            'columns' => self::COLUMNS,
            'rows' => collect($items)->map(fn (array $item, int $index): array => $this->rowValues($item, $index + 1))->all(),
        ])->setPaper('a4', 'landscape')->download('akt-'.$act->act_number.'.pdf');
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<int, string|int|null>
     */
    private function rowValues(array $item, int $index): array
    {
        return [
            $index,
            $item['case_number'] ?? '',
            $item['volume_no'] ?? '',
            $item['employee_fio'] ?? '',
            $this->date($item['archived_at'] ?? null),
            $item['retention_years'] ?? 'постоянно',
            $item['retention_basis'] ?? '',
            $item['pages_count'] ?? '',
        ];
    }

    private function date(?string $value): string
    {
        return $value ? Carbon::parse($value)->format('d.m.Y') : '—';
    }
}
