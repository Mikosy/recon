<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Batch;
use App\Services\Recon\Reconciler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BatchController extends Controller
{
    public function index(Request $request)
    {
        $this->allow(Permission::ViewBatches);

        $batches = Batch::with('creator')
            ->when($request->q, fn ($query, $term) => $query->where(
                fn ($w) => $w->where('batch_no', 'like', "%{$term}%")
                    ->orWhere('original_filename', 'like', "%{$term}%")
            ))
            ->when($request->status, fn ($query, $s) => $query->where('status', $s))
            ->when($request->from, fn ($query, $d) => $query->whereDate('start_date', '>=', $d))
            ->when($request->to, fn ($query, $d) => $query->whereDate('end_date', '<=', $d))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // "Needs attention" cards: only on the plain first page, no filters
        $attention = $request->hasAny(['q', 'status', 'from', 'to', 'page'])
            ? collect()
            : Batch::where('status', 'flagged')->latest()->take(4)->get();

        return view('batches.index', compact('batches', 'attention'));
    }

    /** Upload a file: the batch is created automatically and checked straight away. */
    public function store(Request $request, Reconciler $recon): RedirectResponse
    {
        $this->allow(Permission::CreateBatch);
        $this->allow(Permission::UploadFile);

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

        // ingest() labels batches as 'api'; this one came from the web page
        $batch->update(['source' => 'web']);

        return redirect()->route('batches.show', $batch)
            ->with('status', "Batch {$batch->batch_no} created: {$batch->status->label()}.");
    }

    public function show(Request $request, Batch $batch)
    {
        $this->allow(Permission::ViewBatches);

        $summary = $batch->issues()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $issues = $batch->issues()
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->orderBy('type')
            ->orderBy('file_line')
            ->paginate(50)
            ->withQueryString();

        return view('batches.show', [
            'batch'   => $batch->load('creator'),
            'issues'  => $issues,
            'summary' => $summary,
        ]);
    }

    /** Upload a file against an existing batch (replaces its previous result). */
    public function upload(Request $request, Batch $batch, Reconciler $recon): RedirectResponse
    {
        $this->allow(Permission::UploadFile);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:20480'],
        ]);

        $batch = $recon->verify($batch, $request->file('file'));

        return redirect()->route('batches.show', $batch)
            ->with('status', "Verification finished: {$batch->status->label()}.");
    }

    private function allow(Permission $permission): void
    {
        abort_unless(auth()->user()->hasPermission($permission), 403);
    }
}