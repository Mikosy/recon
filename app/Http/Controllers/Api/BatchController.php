<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Services\Recon\Reconciler;
use App\Services\Recon\Totals;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BatchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->allow($request, Permission::ViewBatches);

        $batches = Batch::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')
            ->paginate(20);

        return response()->json($batches);
    }

    public function show(Request $request, Batch $batch): JsonResponse
    {
        $this->allow($request, Permission::ViewBatches);

        return response()->json($batch);
    }

    /**
     * The settlement engine sends a batch.
     * 201 = a new batch was created, 200 = an existing batch_no was updated.
     */
    public function store(Request $request, Reconciler $recon): JsonResponse
    {
        $this->allow($request, Permission::IngestBatches);

        $data = $request->validate(array_merge([
            'batch_no'   => ['nullable', 'integer', 'min:1'],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'totals'     => ['required', 'array'],
            'channels'   => ['nullable', 'array'], // accepted, not used yet
        ], Totals::rules()));

        $batch = $recon->ingest($data, $request->user());

        return response()->json(
            array_merge($batch->toArray(), ['created' => $batch->wasRecentlyCreated]),
            $batch->wasRecentlyCreated ? 201 : 200,
        );
    }

    private function allow(Request $request, Permission $permission): void
    {
        abort_unless($request->user()->hasPermission($permission), 403);
    }
}