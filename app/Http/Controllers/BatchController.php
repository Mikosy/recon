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
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // "Needs attention" cards: flagged batches nobody has reviewed yet.
        // Only on the plain first page, no filters.
        $attention = $request->hasAny(['q', 'status', 'from', 'to', 'page'])
            ? collect()
            : Batch::where('status', 'flagged')->whereNull('reviewed_at')->latest('id')->take(4)->get();

        return view('batches.index', compact('batches', 'attention'));
    }

    public function show(Batch $batch)
    {
        $this->allow(Permission::ViewBatches);

        return view('batches.show', [
            'batch'  => $batch->load(['creator', 'reviewer']),
            'events' => $batch->events()->with('user')->latest('id')->limit(100)->get(),
        ]);
    }

    /** Upload a file for this batch (or upload again: the new result replaces the old one). */
    public function upload(Request $request, Batch $batch, Reconciler $recon): RedirectResponse
    {
        $this->allow(Permission::UploadFile);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:20480'],
        ]);

        $recon->verify($batch, $request->file('file'), $request->user());

        return redirect()->route('batches.show', $batch)->with('status', 'File uploaded and checked.');
    }

    /** Mark a flagged batch as reviewed, with a note. */
    public function review(Request $request, Batch $batch, Reconciler $recon): RedirectResponse
    {
        $this->allow(Permission::ReviewBatches);

        $data = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $recon->review($batch, $request->user(), $data['note']);

        return redirect()->route('batches.show', $batch)->with('status', 'Batch marked as reviewed.');
    }

    /** Remove the review. */
    public function reopen(Request $request, Batch $batch, Reconciler $recon): RedirectResponse
    {
        $this->allow(Permission::ReviewBatches);

        $recon->reopen($batch, $request->user());

        return redirect()->route('batches.show', $batch)->with('status', 'Review removed.');
    }

    private function allow(Permission $permission): void
    {
        abort_unless(auth()->user()->hasPermission($permission), 403);
    }
}