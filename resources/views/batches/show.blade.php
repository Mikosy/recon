@extends('layouts.app')
@section('title', 'Batch ' . $batch->batch_no)
@section('content')
@php
    $pending = $batch->status->value === 'pending';
    $failed  = $batch->failedChecks();
    $checks  = count(config('recon.fields'));
    $period  = $batch->start_date->isSameDay($batch->end_date)
        ? $batch->start_date->format('d M Y')
        : $batch->start_date->format('d M') . ' – ' . $batch->end_date->format('d M Y');
@endphp

<div class="title">
    <a class="icon-btn soft" href="{{ route('batches.index') }}" title="Back"><x-icon name="arrow-left" /></a>
    <h1>Batch {{ $batch->batch_no }}</h1>
    <span class="pill {{ $batch->status->color() }}">{{ $batch->status->label() }}</span>
</div>

@if($batch->origin === 'engine')
    <p class="meta">Received from the settlement engine on {{ ($batch->received_at ?? $batch->created_at)->format('d M Y, H:i') }} · revision {{ $batch->revision }}</p>
@else
    <p class="meta">Created by {{ $batch->creator?->name }} on {{ $batch->created_at->format('d M Y, H:i') }}</p>
@endif

@if($pending)
    <p class="hint">No file has been uploaded for this batch yet.</p>
@elseif($failed === 0)
    <div class="flash">All {{ $checks }} totals match the settlement engine.</div>
@else
    <div class="errors">{{ $failed }} of {{ $checks }} totals differ from the settlement engine.</div>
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
                <td>{{ $field['label'] }}</td>
                <td class="num">{{ $fmt($d['file'] ?? null) }}</td>
                <td class="num">{{ $fmt($batch->system_totals[$key] ?? null) }}</td>
                <td class="num">{{ $d ? $fmt($d['difference']) : '—' }}</td>
                <td>
                    @if(! $d) <span class="mute">Waiting for file</span>
                    @elseif($d['ok']) <span class="pill green">Match</span>
                    @else <span class="pill red">Differs</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection