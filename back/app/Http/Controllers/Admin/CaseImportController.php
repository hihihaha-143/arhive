<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ImportTemplateExporter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCasesRequest;
use App\Imports\CasesImporter;
use App\Models\Box;
use App\Models\StoragePeriod;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CaseImportController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Admin/Cases/Import', [
            'boxes' => Box::query()
                ->with('shelf.rack')
                ->orderBy('code')
                ->get()
                ->map(fn (Box $box): array => [
                    'id' => $box->id,
                    'code' => $box->code,
                    'place' => $box->shelf
                        ? ($box->shelf->rack?->code.' / '.$box->shelf->code)
                        : 'на полу',
                ]),
            'periods' => StoragePeriod::orderBy('sort_order')->get(['id', 'label', 'years', 'is_permanent']),
        ]);
    }

    public function store(ImportCasesRequest $request, CasesImporter $importer): RedirectResponse
    {
        $data = $request->validated();

        $isPermanent = (bool) ($data['is_permanent'] ?? false);

        $report = $importer->import($request->file('file'), [
            'archived_at' => $data['archived_at'],
            'retention_years' => $isPermanent ? null : ($data['retention_years'] ?? null),
            'is_permanent' => $isPermanent,
            'box_id' => $data['box_id'] ?? null,
        ]);

        return redirect()
            ->route('admin.cases.import')
            ->with('import_report', $report)
            ->with('success', sprintf(
                'Импорт завершён: создано %d, обновлено %d, ошибок %d.',
                $report['created'],
                $report['updated'],
                count($report['errors']),
            ));
    }

    /**
     * Шаблон импорта: Excel по умолчанию, Word — ?format=docx.
     */
    public function template(\Illuminate\Http\Request $request, ImportTemplateExporter $exporter)
    {
        return $request->string('format')->toString() === 'docx'
            ? $exporter->word()
            : $exporter->download();
    }
}
