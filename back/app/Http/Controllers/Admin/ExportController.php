<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ExportJob;
use App\Models\Export;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ExportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['inventory'])],
            'format' => ['required', Rule::in(['xlsx', 'docx', 'pdf'])],
        ]);

        $export = Export::create([
            ...$data,
            'user_id' => $request->user()->id,
            'status' => 'pending',
            'params' => [],
        ]);

        ExportJob::dispatch($export->id);

        return back()->with('success', 'Выгрузка поставлена в очередь.');
    }

    public function download(Export $export)
    {
        abort_unless($export->status === 'ready' && $export->file_path, 404);
        abort_unless(Storage::disk('local')->exists($export->file_path), 404);

        return Storage::disk('local')->download(
            $export->file_path,
            basename($export->file_path),
        );
    }
}
