@extends('layouts.app')
@section('title', 'Batch ' . $batch->batch_no)
@section('content')
@php
    $canUpload = auth()->user()->hasPermission(\App\Enums\Permission::UploadFile);
    $canReview = auth()->user()->hasPermission(\App\Enums\Permission::ReviewBatches);
    $pending   = $batch->status->value === 'pending';
    $flagged   = $batch->status->value === 'flagged';
    $reviewed  = $batch->isReviewed();
    $failed    = $batch->failedChecks();
    $checks    = count(config('recon.fields'));
    $period    = $batch->start_date->isSameDay($batch->end_date)
        ? $batch->start_date->format('d M Y')
        : $batch->start_date->format('d M') . ' – ' . $batch->end_date->format('d M Y');
    $headers   = collect(config('recon.fields'))->pluck('columns')->flatten()->filter()->unique()->implode(', ');
@endphp

<div class="title">
    <a class="icon-btn soft" href="{{ route('batches.index') }}" title="Back"><x-icon name="arrow-left" /></a>
    <h1>Batch {{ $batch->batch_no }}</h1>
    <span class="pill {{ $batch->status->color() }}">{{ $batch->status->label() }}</span>
    @if($reviewed)<span class="pill grey">Reviewed</span>@endif

    <div class="right">
        @if($canReview && $flagged && ! $reviewed)
            <button type="button" class="btn ghost" onclick="document.getElementById('review-batch').showModal()">Mark as reviewed</button>
        @endif

        @if($canReview && $reviewed)
            <form class="inline" method="POST" action="{{ route('batches.reopen', $batch) }}"
                  onsubmit="return confirm('Remove the review and open this batch again?')">
                @csrf
                @method('DELETE')
                <button class="btn ghost">Remove review</button>
            </form>
        @endif

        @if($canUpload)
            <button type="button" class="btn" onclick="document.getElementById('upload-file').showModal()">
                {{ $pending ? 'Upload file' : 'Upload again' }}
            </button>
        @endif
    </div>
</div>

@if($batch->origin === 'engine')
    <p class="meta">Received from the settlement engine on {{ ($batch->received_at ?? $batch->created_at)->format('d M Y, H:i') }} · revision {{ $batch->revision }}</p>
@else
    <p class="meta">Created by {{ $batch->creator?->name }} on {{ $batch->created_at->format('d M Y, H:i') }}</p>
@endif

@if($pending)
    <p class="hint">No file has been uploaded for this batch yet.{{ $canUpload ? ' Use "Upload file" to check it against the totals below.' : '' }}</p>
@elseif($failed === 0)
    <div class="flash">All {{ $checks }} totals match the settlement engine.</div>
@else
    <div class="errors">{{ $failed }} of {{ $checks }} totals differ from the settlement engine.{{ $canUpload && ! $reviewed ? ' Fix the file and upload it again, or mark the batch as reviewed.' : '' }}</div>
@endif

@if($reviewed)
    <div class="stat" style="margin-bottom:16px">
        <small>Reviewed by {{ $batch->reviewer?->name ?? 'a user' }} · {{ $batch->reviewed_at->format('d M Y, H:i') }}</small>
        <strong class="sm" style="font-weight:400">{{ $batch->review_note }}</strong>
    </div>
@endif

<div class="stats">
    <div class="stat"><small>Period</small><strong class="sm">{{ $period }}</strong></div>
    <div class="stat"><small>Revision</small><strong>{{ $batch->revision }}</strong></div>
    <div class="stat"><small>Verified</small><strong class="sm">{{ $batch->verified_at?->format('d M Y, H:i') ?? '—' }}</strong></div>
    <div class="stat"><small>File</small><strong class="sm">{{ $batch->original_filename ?? '—' }}</strong></div>
</div>

<h4 class="section">Totals comparison</h4>
<div class="tbl-scroll">
    <table class="tbl">
        <thead>
        <tr><th>Check</th><th class="num">Your file</th><th class="num">Settlement engine</th><th class="num">Difference</th><th>Result</th></tr>
        </thead>
        <tbody>
        @foreach(config('recon.fields') as $key => $field)
            @php
                $d   = $batch->differences[$key] ?? null;
                $fmt = fn ($v) => $v === null ? '—' : ($field['type'] === 'count' ? number_format($v) : number_format($v, 2));
            @endphp
            <tr class="{{ $d && ! $d['ok'] ? 'bad' : '' }}">
                <td>
                    {{ $field['label'] }}
                    <small class="mute" style="display:block;font-size:10.5px">
                        {{ $field['type'] === 'count' ? 'Number of rows in the file' : 'Sum of: ' . implode(' + ', $field['columns']) }}
                    </small>
                </td>
                <td class="num">{{ $fmt($d['file'] ?? null) }}</td>
                <td class="num">{{ $fmt($batch->system_totals[$key] ?? null) }}</td>
                <td class="num">{{ $d ? $fmt($d['difference']) : '—' }}</td>
                <td>
                    @if(! $d) <span class="mute">Waiting for file</span>
                    @elseif($d['ok']) <span class="pill green">Match</span>
                    @else <span class="pill red">File {{ $d['difference'] > 0 ? 'higher' : 'lower' }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<h4 class="section">Activity</h4>
<div class="tbl-scroll">
    <table class="tbl">
        <thead><tr><th>When</th><th>Who</th><th>What happened</th></tr></thead>
        <tbody>
        @forelse($events as $event)
            <tr>
                <td class="mute" style="white-space:nowrap">{{ $event->created_at->format('d M Y, H:i') }}</td>
                <td style="white-space:nowrap">{{ $event->user?->name ?? 'System' }}</td>
                <td style="padding:12px 10px">{{ $event->describe() }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="mute" style="height:70px;text-align:center">No activity recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if($canUpload)
    <dialog id="upload-file">
        <form method="POST" action="{{ route('batches.upload', $batch) }}" enctype="multipart/form-data">
            @csrf
            <h3>{{ $pending ? 'Upload file' : 'Upload again' }}</h3>
            <p>
                {{ $pending ? 'The file is checked against the totals for this batch.' : 'The new file replaces the previous result for this batch.' }}
                The file needs these columns: {{ $headers }}.
            </p>
            <label>CSV or Excel file <input type="file" name="file" accept=".xlsx,.csv,.txt" required></label>
            <div class="actions">
                <button type="button" class="btn ghost" onclick="this.closest('dialog').close()">Cancel</button>
                <button class="btn">Check file</button>
            </div>
        </form>
    </dialog>
@endif

@if($canReview && $flagged && ! $reviewed)
    <dialog id="review-batch">
        <form method="POST" action="{{ route('batches.review', $batch) }}">
            @csrf
            <h3>Mark as reviewed</h3>
            <p>Write why the differences are accepted, or how they were resolved. The note is saved in the activity log. A new upload, or new totals from the engine, remove the review.</p>
            <label>Note
                <textarea name="note" rows="4" required minlength="3" maxlength="1000"
                          style="display:block;width:100%;margin-top:4px;padding:10px 12px;border:0;border-radius:10px;background:var(--soft);font:inherit;color:var(--ink)"></textarea>
            </label>
            <div class="actions">
                <button type="button" class="btn ghost" onclick="this.closest('dialog').close()">Cancel</button>
                <button class="btn">Save review</button>
            </div>
        </form>
    </dialog>
@endif
@endsection