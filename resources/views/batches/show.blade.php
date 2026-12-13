@extends('layouts.app')
@section('title', $batch->batch_no)
@section('content')
@php
    $canUpload = auth()->user()->hasPermission(\App\Enums\Permission::UploadFile);
    $period    = $batch->start_date->isSameDay($batch->end_date)
        ? $batch->start_date->format('d M Y')
        : $batch->start_date->format('d M') . ' – ' . $batch->end_date->format('d M Y');
@endphp

<div class="title">
    <a class="icon-btn soft" href="{{ route('batches.index') }}" title="Back"><x-icon name="arrow-left" /></a>
    <h1>{{ $batch->batch_no }}</h1>
    <span class="pill {{ $batch->status->color() }}">{{ $batch->status->label() }}</span>
    <div class="right">
        @if($canUpload)
            <button type="button" class="btn" onclick="document.getElementById('reupload').showModal()">{{ $batch->verified_at ? 'Upload again' : 'Upload file' }}</button>
        @endif
    </div>
</div>
<p class="meta">Created by {{ $batch->creator?->name }} ({{ $batch->source }}) on {{ $batch->created_at->format('d M Y, H:i') }}</p>

<div class="stats">
    <div class="stat"><small>Period</small><strong class="sm">{{ $period }}</strong></div>
    <div class="stat"><small>Flagged rows</small><strong>{{ number_format($batch->issue_count) }}</strong></div>
    <div class="stat"><small>Verified</small><strong class="sm">{{ $batch->verified_at?->format('d M Y, H:i') ?? '—' }}</strong></div>
    <div class="stat"><small>File</small><strong class="sm">{{ $batch->original_filename ?? '—' }}</strong></div>
</div>

<h4 class="section">Totals comparison</h4>
<div class="tbl-scroll">
    <table class="tbl">
        <thead>
        <tr><th>Check</th><th class="num">File</th><th class="num">System</th><th class="num">Difference</th><th>Result</th></tr>
        </thead>
        <tbody>
        @foreach(config('recon.fields') as $key => $field)
            @php
                $d   = $batch->differences[$key] ?? null;
                $fmt = fn ($v) => $v === null ? '—' : ($field['type'] === 'count' ? number_format($v) : number_format($v, 2));
            @endphp
            <tr class="{{ $d && ! $d['ok'] ? 'bad' : '' }}">
                <td>{{ $field['label'] }}</td>
                <td class="num">{{ $fmt($d['file'] ?? null) }}</td>
                <td class="num">{{ $fmt($d['system'] ?? ($batch->system_totals[$key] ?? null)) }}</td>
                <td class="num">{{ $d ? $fmt($d['difference']) : '—' }}</td>
                <td>
                    @if(! $d) <span class="mute">Waiting for file</span>
                    @elseif($d['ok']) <span class="pill green">Match</span>
                    @else <span class="pill red">Flagged</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

@if($batch->verified_at)
    <h4 class="section">Flagged rows ({{ number_format($batch->issue_count) }})</h4>

    @if($batch->issue_count === 0)
        <p class="mute">No row-level problems found.</p>
    @else
        <div class="chips">
            <a href="{{ route('batches.show', $batch) }}" class="{{ request('type') ? '' : 'on' }}">All {{ number_format($batch->issue_count) }}</a>
            @foreach(\App\Enums\IssueType::cases() as $type)
                @if(($summary[$type->value] ?? 0) > 0)
                    <a href="{{ route('batches.show', [$batch, 'type' => $type->value]) }}" class="{{ request('type') === $type->value ? 'on' : '' }}">{{ $type->label() }} {{ number_format($summary[$type->value]) }}</a>
                @endif
            @endforeach
        </div>

        <div class="tbl-scroll">
            <table class="tbl">
                <thead>
                <tr><th>Issue</th><th>Reference | Terminal</th><th class="num">Line</th><th>Field</th><th class="num">File</th><th class="num">System</th></tr>
                </thead>
                <tbody>
                @foreach($issues as $issue)
                    <tr>
                        <td>{{ $issue->type->label() }}</td>
                        <td>{{ $issue->row_key }}</td>
                        <td class="num">{{ $issue->file_line ?? '—' }}</td>
                        <td>{{ $issue->field ?? '—' }}</td>
                        <td class="num">{{ $issue->file_value !== null ? number_format($issue->file_value, 2) : '—' }}</td>
                        <td class="num">{{ $issue->system_value !== null ? number_format($issue->system_value, 2) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{ $issues->links() }}

        @if($batch->issue_count > config('recon.max_issues'))
            <p class="mute">Showing the first {{ number_format(config('recon.max_issues')) }} of {{ number_format($batch->issue_count) }} flagged rows.</p>
        @endif
    @endif
@endif

@if($canUpload)
    <dialog id="reupload">
        <form method="POST" action="{{ route('batches.upload', $batch) }}" enctype="multipart/form-data">
            @csrf
            <h3>{{ $batch->verified_at ? 'Upload again' : 'Upload file' }}</h3>
            <p>{{ $batch->verified_at ? 'The new file replaces the previous result for this batch.' : 'The file is checked against the system for this batch period.' }}</p>
            <label>CSV or Excel file <input type="file" name="file" accept=".xlsx,.csv,.txt" required></label>
            <div class="actions">
                <button type="button" class="btn ghost" onclick="this.closest('dialog').close()">Cancel</button>
                <button class="btn">Verify</button>
            </div>
        </form>
    </dialog>
@endif
@endsection