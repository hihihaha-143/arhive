<?php

namespace App\Jobs;

use App\Exports\DocumentBuilder;
use App\Models\Export;
use App\Reports\InventoryDocument;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ExportJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public function __construct(public int $exportId) {}

    public function handle(DocumentBuilder $builder): void
    {
        $export = Export::find($this->exportId);

        if (! $export) {
            return;
        }

        $export->update(['status' => 'processing']);

        try {
            $document = match ($export->type) {
                'inventory' => new InventoryDocument(),
                default => throw new \RuntimeException('Неизвестный тип выгрузки: '.$export->type),
            };

            $path = 'exports/'.$export->id.'-'.now()->format('YmdHis').'.'.$export->format;

            Storage::disk('local')->makeDirectory('exports');

            $builder->write(
                $export->format,
                Storage::disk('local')->path($path),
                $document->title(),
                $document->columns(),
                $document->rows(),
                $document->meta(),
            );

            $export->update([
                'status' => 'ready',
                'file_path' => $path,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            $export->update([
                'status' => 'failed',
                'error' => mb_substr($e->getMessage(), 0, 500),
            ]);
        }
    }
}
