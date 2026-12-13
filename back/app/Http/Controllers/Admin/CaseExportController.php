<?php

namespace App\Http\Controllers\Admin;

use App\Exports\CasesExporter;
use App\Http\Controllers\Controller;
use App\Models\ArchiveCase;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CaseExportController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:cases,id'],
            'format' => ['required', Rule::in(['xlsx', 'docx', 'pdf'])],
        ], [
            'ids.required' => 'Не выбрано ни одного дела.',
            'format.required' => 'Выберите формат файла.',
        ]);

        $cases = ArchiveCase::query()
            ->with('box.shelf.rack')
            ->whereIn('id', $data['ids'])
            ->orderBy('case_number')
            ->orderBy('volume_no')
            ->get();

        $exporter = new CasesExporter($cases);

        return match ($data['format']) {
            'xlsx' => $exporter->xlsx(),
            'docx' => $exporter->docx(),
            'pdf' => $exporter->pdf(),
        };
    }
}
