<?php

namespace App\Http\Controllers\Admin;

use App\Exports\RequestBlankExporter;
use App\Http\Controllers\Controller;
use App\Models\ArchiveCase;
use App\Models\ArchiveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ArchiveRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'status' => $request->string('status')->toString(),
            'date_from' => $request->string('date_from')->toString(),
            'date_to' => $request->string('date_to')->toString(),
        ];

        $items = ArchiveRequest::query()
            ->with('department:id,name')
            ->when($filters['q'] !== '', fn ($query) => $query->where(function ($inner) use ($filters): void {
                $inner->where('request_number', 'like', '%'.$filters['q'].'%')
                    ->orWhere('applicant_lastname', 'like', '%'.$filters['q'].'%')
                    ->orWhere('case_description', 'like', '%'.$filters['q'].'%');
            }))
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['date_from'] !== '', fn ($query) => $query->whereDate('created_at', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($query) => $query->whereDate('created_at', '<=', $filters['date_to']))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ArchiveRequest $item): array => [
                'id' => $item->id,
                'number' => $item->request_number,
                'applicant' => $item->applicant_lastname,
                'department' => $item->department?->name,
                'case_description' => $item->case_description,
                'case_number' => $item->case_number,
                'needed_until' => $item->needed_until?->format('d.m.Y'),
                'status' => $item->status,
                'status_label' => $item->status_label,
                'has_scan' => $item->approval_document_path !== null,
                'created_at' => $item->created_at?->format('d.m.Y H:i'),
            ]);

        return Inertia::render('Admin/Requests/Index', [
            'items' => $items,
            'statuses' => ArchiveRequest::STATUSES,
            'filters' => $filters,
        ]);
    }

    public function show(ArchiveRequest $archiveRequest): Response
    {
        $archiveRequest->load('department:id,name');

        return Inertia::render('Admin/Requests/Show', [
            'request' => [
                'id' => $archiveRequest->id,
                'number' => $archiveRequest->request_number,
                'applicant' => $archiveRequest->applicant_lastname,
                'department' => $archiveRequest->department?->name,
                'case_description' => $archiveRequest->case_description,
                'case_number' => $archiveRequest->case_number,
                'volume_no' => $archiveRequest->volume_no,
                'reason' => $archiveRequest->reason,
                'needed_until' => $archiveRequest->needed_until?->format('d.m.Y'),
                'status' => $archiveRequest->status,
                'status_label' => $archiveRequest->status_label,
                'admin_comment' => $archiveRequest->admin_comment,
                'has_scan' => $archiveRequest->approval_document_path !== null,
                'scan_name' => $archiveRequest->approval_document_name,
                'created_at' => $archiveRequest->created_at?->format('d.m.Y H:i'),
                'ip_address' => $archiveRequest->ip_address,
                'public_token' => $archiveRequest->public_token,
            ],
            'statuses' => ArchiveRequest::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, ArchiveRequest $archiveRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ArchiveRequest::STATUSES))],
            'admin_comment' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.required' => 'Выберите статус.',
        ]);

        $archiveRequest->update([
            'status' => $data['status'],
            'admin_comment' => $data['admin_comment'] ?? null,
        ]);

        return back()->with('success', 'Статус обновлён.');
    }

    public function uploadScan(Request $request, ArchiveRequest $archiveRequest): RedirectResponse
    {
        $data = $request->validate([
            'scan' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'scan.required' => 'Выберите файл.',
            'scan.mimes' => 'Нужен PDF.',
            'scan.max' => 'Файл больше 10 МБ.',
        ]);

        if ($archiveRequest->approval_document_path) {
            Storage::disk('local')->delete($archiveRequest->approval_document_path);
        }

        $file = $data['scan'];
        $path = $file->storeAs(
            'requests/'.$archiveRequest->id,
            $archiveRequest->request_number.'.pdf',
            'local',
        );

        $archiveRequest->update([
            'approval_document_path' => $path,
            'approval_document_name' => $file->getClientOriginalName(),
        ]);

        return back()->with('success', 'Скан загружен.');
    }

    public function downloadScan(ArchiveRequest $archiveRequest)
    {
        abort_if(! $archiveRequest->approval_document_path, 404);
        abort_unless(Storage::disk('local')->exists($archiveRequest->approval_document_path), 404);

        return Storage::disk('local')->download(
            $archiveRequest->approval_document_path,
            $archiveRequest->approval_document_name ?: 'scan.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function attachCase(Request $request, ArchiveRequest $archiveRequest): RedirectResponse
    {
        $data = $request->validate([
            'case_id' => ['required', 'integer', 'exists:cases,id'],
        ], [
            'case_id.required' => 'Выберите дело из подсказки.',
        ]);

        $case = ArchiveCase::findOrFail($data['case_id']);

        $archiveRequest->update([
            'case_number' => $case->case_number,
            'volume_no' => $case->volume_no,
        ]);

        return back()->with('success', 'Заявка привязана к делу '.$case->display_number.'.');
    }

    /**
     * Подсказка для привязки: поиск дел по номеру и ФИО.
     */
    public function searchCases(Request $request)
    {
        $term = $request->string('q')->trim()->toString();

        if (mb_strlen($term) < 2) {
            return response()->json(['items' => []]);
        }

        $items = ArchiveCase::query()
            ->search($term)
            ->orderBy('case_number')
            ->orderBy('volume_no')
            ->limit(12)
            ->get()
            ->map(fn (ArchiveCase $case): array => [
                'id' => $case->id,
                'number' => $case->display_number,
                'fio' => $case->employee_fio,
            ]);

        return response()->json(['items' => $items]);
    }

    public function blank(Request $request, ArchiveRequest $archiveRequest, RequestBlankExporter $exporter)
    {
        return $request->string('format')->toString() === 'pdf'
            ? $exporter->pdf($archiveRequest)
            : $exporter->docx($archiveRequest);
    }
}
