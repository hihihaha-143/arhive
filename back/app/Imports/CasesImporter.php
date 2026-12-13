<?php

namespace App\Imports;

use App\Models\ArchiveCase;
use App\Models\Box;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpWord\Element\Table as WordTable;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Импорт дел из Excel/CSV.
 *
 * Ожидаемые колонки (порядок или шапка): номер | ФИО | адрес
 * Опционально: том, дата рождения, должность, дата архивации, срок, страниц, коробка.
 * Повторный импорт обновляет существующий (case_number, volume_no), а не дублирует.
 */
class CasesImporter
{
    private const HEADER_MAP = [
        'номер' => 'case_number',
        'номер дела' => 'case_number',
        'фио' => 'employee_fio',
        'ф.и.о.' => 'employee_fio',
        'адрес' => 'employee_address',
        'том' => 'volume_no',
        'дата рождения' => 'employee_birth_date',
        'должность' => 'employee_position',
        'дата архивации' => 'archived_at',
        'дата архив.' => 'archived_at',
        'срок' => 'retention_years',
        'страниц' => 'pages_count',
        'коробка' => 'box_code',
    ];

    /** @var array<int, array{row: int, message: string}> */
    private array $errors = [];

    private int $created = 0;

    private int $updated = 0;

    private int $skipped = 0;

    /**
     * @param  array{archived_at: string, retention_years: int|null, is_permanent: bool, box_id: int|null}  $defaults
     * @return array{created: int, updated: int, skipped: int, errors: array<int, array{row: int, message: string}>}
     */
    public function import(UploadedFile $file, array $defaults): array
    {
        try {
            $rows = $this->readRows($file);
        } catch (\Throwable $e) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => [['row' => 1, 'message' => $e->getMessage()]],
            ];
        }

        if ($rows === []) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => [['row' => 1, 'message' => 'Файл пуст.']]];
        }

        $header = $this->resolveHeader($rows[0]);
        $startRow = $header === null ? 0 : 1;

        $boxes = Box::pluck('id', 'code');

        DB::transaction(function () use ($rows, $header, $startRow, $defaults, $boxes): void {
            foreach (array_slice($rows, $startRow) as $index => $row) {
                $rowNumber = $startRow + $index + 1;

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $data = $this->normalizeRow($row, $header);

                if ($data === null) {
                    $this->errors[] = ['row' => $rowNumber, 'message' => 'Не указан номер дела или ФИО.'];

                    continue;
                }

                try {
                    $values = $this->buildValues($data, $defaults, $boxes, $rowNumber);
                } catch (\Throwable $e) {
                    $this->errors[] = ['row' => $rowNumber, 'message' => $e->getMessage()];

                    continue;
                }

                if ($values === null) {
                    continue;
                }

                $case = ArchiveCase::withTrashed()->firstOrNew([
                    'case_number' => $values['case_number'],
                    'volume_no' => $values['volume_no'],
                ]);

                $exists = $case->exists;
                $case->fill($values);
                $case->deleted_at = null;
                $case->save();

                $exists ? $this->updated++ : $this->created++;
            }
        });

        return [
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'errors' => $this->errors,
        ];
    }

    /**
     * Шапка распознаётся по названиям колонок; иначе — позиционный формат.
     *
     * @param  array<int, mixed>  $firstRow
     * @return array<string, int>|null
     */
    private function resolveHeader(array $firstRow): ?array
    {
        $map = [];

        foreach ($firstRow as $index => $value) {
            $key = mb_strtolower(trim((string) $value));

            if (isset(self::HEADER_MAP[$key])) {
                $map[self::HEADER_MAP[$key]] = $index;
            }
        }

        return isset($map['case_number']) || isset($map['employee_fio']) ? $map : null;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>|null  $header
     * @return array<string, mixed>|null
     */
    private function normalizeRow(array $row, ?array $header): ?array
    {
        $value = function (string $field, int $fallbackPosition) use ($row, $header) {
            $index = $header[$field] ?? $fallbackPosition;

            return $row[$index] ?? null;
        };

        $caseNumber = trim((string) $value('case_number', 0));
        $fio = trim((string) $value('employee_fio', 1));

        if ($caseNumber === '' || $fio === '') {
            return null;
        }

        return [
            'case_number' => $caseNumber,
            'employee_fio' => $fio,
            'employee_address' => trim((string) $value('employee_address', 2)) ?: null,
            'volume_no' => $value('volume_no', -1),
            'employee_birth_date' => $value('employee_birth_date', -1),
            'employee_position' => $value('employee_position', -1),
            'archived_at' => $value('archived_at', -1),
            'retention_years' => $value('retention_years', -1),
            'pages_count' => $value('pages_count', -1),
            'box_code' => $value('box_code', -1),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{archived_at: string, retention_years: int|null, is_permanent: bool, box_id: int|null}  $defaults
     * @param  \Illuminate\Support\Collection<string, int>  $boxes
     * @return array<string, mixed>|null
     */
    private function buildValues(array $data, array $defaults, $boxes, int $rowNumber): ?array
    {
        $volume = $data['volume_no'];
        $volumeNo = ($volume === -1 || $volume === null || $volume === '') ? 1 : (int) $volume;

        if ($volumeNo < 1) {
            throw new \RuntimeException('Номер тома должен быть больше нуля.');
        }

        $archivedAt = $this->parseDate($data['archived_at']) ?? $defaults['archived_at'];
        $isPermanent = $defaults['is_permanent'];
        $years = $defaults['retention_years'];

        $rowRetention = $data['retention_years'];

        if ($rowRetention !== -1 && $rowRetention !== null && $rowRetention !== '') {
            if (is_string($rowRetention) && mb_strtolower(trim($rowRetention)) === 'постоянно') {
                $isPermanent = true;
                $years = null;
            } elseif (is_numeric($rowRetention)) {
                $isPermanent = false;
                $years = (int) $rowRetention;
            } else {
                throw new \RuntimeException('Срок хранения должен быть числом лет или «постоянно».');
            }
        }

        if (! $isPermanent && ! $years) {
            throw new \RuntimeException('Не указан срок хранения.');
        }

        $boxId = $defaults['box_id'];
        $boxCode = trim((string) ($data['box_code'] ?? ''));

        if ($boxCode !== '') {
            $boxId = $boxes[$boxCode] ?? null;

            if ($boxId === null) {
                throw new \RuntimeException("Коробка «{$boxCode}» не найдена.");
            }
        }

        $pages = $data['pages_count'];
        $pagesCount = ($pages === -1 || $pages === null || $pages === '') ? null : (int) $pages;

        if ($pagesCount !== null && $pagesCount < 0) {
            throw new \RuntimeException('Количество страниц не может быть отрицательным.');
        }

        return [
            'case_number' => $data['case_number'],
            'volume_no' => $volumeNo,
            'employee_fio' => $data['employee_fio'],
            'employee_address' => $data['employee_address'],
            'employee_birth_date' => $this->parseDate($data['employee_birth_date']),
            'employee_position' => trim((string) ($data['employee_position'] ?? '')) ?: null,
            'box_id' => $boxId,
            'archived_at' => $archivedAt,
            'retention_years' => $isPermanent ? null : $years,
            'is_permanent' => $isPermanent,
            'pages_count' => $pagesCount,
            'status' => 'active',
        ];
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === -1) {
            return null;
        }

        if (is_numeric($value) && (float) $value > 1000) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $raw = trim((string) $value);

        foreach (['d.m.Y', 'Y-m-d', 'd/m/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $raw)->format('Y-m-d');
            } catch (\Throwable) {
                // пробуем следующий формат
            }
        }

        throw new \RuntimeException("Не удалось разобрать дату «{$raw}».");
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Читает строки из Excel/CSV или из Word (.docx): таблица либо строки через «|».
     *
     * @return array<int, array<int, mixed>>
     */
    private function readRows(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, ['docx'], true)) {
            return $this->readWord($file);
        }

        $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();

        return $sheet->toArray(null, true, true, false);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readWord(UploadedFile $file): array
    {
        $document = WordIOFactory::load($file->getRealPath(), 'Word2007');
        $rows = [];

        foreach ($document->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if ($element instanceof WordTable) {
                    foreach ($element->getRows() as $row) {
                        $cells = [];

                        foreach ($row->getCells() as $cell) {
                            $cells[] = $this->cellText($cell);
                        }

                        $rows[] = $cells;
                    }

                    continue;
                }

                // Строки вида «12-3 | Иванов Иван | адрес».
                if (method_exists($element, 'getText')) {
                    $text = trim((string) $element->getText());

                    if ($text !== '' && str_contains($text, '|')) {
                        $rows[] = array_map('trim', explode('|', $text));
                    }
                }
            }
        }

        if ($rows === []) {
            throw new \RuntimeException('В Word-файле не найдено ни таблицы, ни строк с «|».');
        }

        return $rows;
    }


    /**
     * У ячейки таблицы нет getText(): текст лежит в дочерних элементах.
     */
    private function cellText(object $cell): string
    {
        $text = '';

        foreach ($cell->getElements() as $element) {
            $children = method_exists($element, 'getElements') ? $element->getElements() : [];

            // Контейнер (TextRun) отдаёт текст через детей, иначе текст задвоится.
            if ($children !== []) {
                foreach ($children as $child) {
                    if (method_exists($child, 'getText')) {
                        $text .= (string) $child->getText();
                    }
                }

                continue;
            }

            if (method_exists($element, 'getText')) {
                $text .= (string) $element->getText();
            }
        }

        return trim($text);
    }

}
