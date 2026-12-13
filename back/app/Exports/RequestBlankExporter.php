<?php

namespace App\Exports;

use App\Models\ArchiveRequest;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Типовой бланк заявки на выдачу личного дела.
 * Заполненный — по данным заявки, пустой — для ручного заполнения.
 */
class RequestBlankExporter
{
    private const EMPTY_LINE = '_______________________';

    public function docx(?ArchiveRequest $request): BinaryFileResponse
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection(['marginLeft' => 1000, 'marginRight' => 800]);

        $header = Setting::documentHeader();

        $section->addText($header['org_name'], ['bold' => true, 'size' => 13], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $section->addText('Заявка на выдачу личного дела', ['bold' => true, 'size' => 13], ['alignment' => Jc::CENTER]);
        $section->addText(
            '№ '.($request?->request_number ?? self::EMPTY_LINE).' от '.($request?->created_at?->format('d.m.Y') ?? '«___» __________ 20___ г.'),
            ['size' => 10],
            ['alignment' => Jc::CENTER],
        );
        $section->addTextBreak(1);

        foreach ($this->lines($request) as [$label, $value]) {
            $section->addText($label.': '.$value, ['size' => 11]);
            $section->addTextBreak(0);
        }

        $section->addTextBreak(2);
        $section->addText('Подпись заявителя: ______________  /  ______________________ /', ['size' => 11]);

        $section->addTextBreak(2);
        $section->addText('Отметка архива', ['bold' => true, 'size' => 11]);
        $section->addText('Выдано «____» ______________ 20____ г.', ['size' => 10]);
        $section->addText('Кому: '.($request?->applicant_lastname ?? self::EMPTY_LINE), ['size' => 10]);
        $section->addText('Подпись ответственного: ______________', ['size' => 10]);
        $section->addTextBreak(1);
        $section->addText('Ответственный: '.($header['responsible'] ?: self::EMPTY_LINE), ['size' => 9]);

        $path = tempnam(sys_get_temp_dir(), 'blank-').'.docx';
        WordIOFactory::createWriter($phpWord, 'Word2007')->save($path);

        $name = $request
            ? 'zayavka-'.$request->request_number.'.docx'
            : 'blank-zayavki.docx';

        return response()->download($path, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    public function pdf(?ArchiveRequest $request): Response
    {
        $header = Setting::documentHeader();

        return Pdf::loadView('exports.request-blank', [
            'header' => $header,
            'request' => $request,
            'lines' => $this->lines($request),
            'emptyLine' => self::EMPTY_LINE,
        ])
            ->setPaper('a4')
            ->download($request ? 'zayavka-'.$request->request_number.'.pdf' : 'blank-zayavki.pdf');
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    private function lines(?ArchiveRequest $request): array
    {
        $value = fn (?string $text): string => ($text !== null && trim($text) !== '') ? $text : self::EMPTY_LINE;

        return [
            ['Заявитель (ФИО)', $value($request?->applicant_lastname)],
            ['Отдел', $value($request?->department?->name)],
            ['Предмет заявки', $value($request?->case_description)],
            ['Номер дела', $value($request?->case_number)],
            ['Цель', $value($request?->reason)],
            [
                'Срок, до которого нужно дело',
                $request?->needed_until?->format('d.m.Y') ?? '«____» ______________ 20____ г.',
            ],
            ['Контактный телефон', self::EMPTY_LINE],
        ];
    }
}
