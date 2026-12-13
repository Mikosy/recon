<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Services\Recon\Reconciler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BatchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->allow($request, Permission::ViewBatches);

        $batches = Batch::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20);

        return response()->json($batches);
    }

    public function show(Request $request, Batch $batch): JsonResponse
    {
        $this->allow($request, Permission::ViewBatches);

        return response()->json(
            $batch->load(['issues' => fn ($q) => $q->orderBy('type')->orderBy('file_line')->limit(500)])
        );
    }

    public function store(Request $request, Reconciler $recon): JsonResponse
    {
        $this->allow($request, Permission::CreateBatch);
        $this->allow($request, Permission::UploadFile);

        $data = $request->validate([
            'file'       => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:20480'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $batch = $recon->ingest(
            $request->file('file'),
            $request->user(),
            $data['start_date'] ?? null,
            $data['end_date'] ?? null,
        );

        return response()->json($batch, 201);
    }

    private function allow(Request $request, Permission $permission): void
    {
        abort_unless($request->user()->hasPermission($permission), 403);
    }
}