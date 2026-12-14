<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Batch;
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

        // "Needs attention" cards: only on the plain first page, no filters
        $attention = $request->hasAny(['q', 'status', 'from', 'to', 'page'])
            ? collect()
            : Batch::where('status', 'flagged')->latest('id')->take(4)->get();

        return view('batches.index', compact('batches', 'attention'));
    }

    public function show(Batch $batch)
    {
        $this->allow(Permission::ViewBatches);

        return view('batches.show', ['batch' => $batch->load('creator')]);
    }

    private function allow(Permission $permission): void
    {
        abort_unless(auth()->user()->hasPermission($permission), 403);
    }
}