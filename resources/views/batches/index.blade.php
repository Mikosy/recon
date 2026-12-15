@extends('layouts.app')
@section('title', 'Batches')
@section('content')
@php
    $filtered = request()->hasAny(['q', 'status', 'from', 'to']);
    $heading  = ['pending' => 'Pending', 'matched' => 'Matched', 'flagged' => 'Flagged'][request('status')] ?? null;
    $period   = fn ($b) => $b->start_date->isSameDay($b->end_date)
        ? $b->start_date->format('d M Y')
        : $b->start_date->format('d M') . ' – ' . $b->end_date->format('d M Y');
@endphp

<div class="title">
    <h1>{{ $heading ? $heading . ' batches' : 'Batches' }}</h1>
</div>

@if($attention->isNotEmpty())
    <h4 class="section">Needs attention</h4>
    <div class="cards">
        @foreach($attention as $i => $b)
            <a class="fcard {{ $i === 0 ? 'on' : '' }}" href="{{ route('batches.show', $b) }}">
                <small>Flagged · {{ $b->failedChecks() }} differences</small>
                <strong>Batch {{ $b->batch_no }}</strong>
                <span>{{ $period($b) }}</span>
            </a>
        @endforeach
    </div>
@endif

<h4 class="section">{{ $filtered ? 'Results' : 'All batches' }} ({{ number_format($batches->total()) }})</h4>

<form class="filters" method="GET" action="{{ route('batches.index') }}">
    <input type="hidden" name="q" value="{{ request('q') }}">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <input type="date" name="from" value="{{ request('from') }}" title="From">
    <input type="date" name="to" value="{{ request('to') }}" title="To">
    <button class="btn">Filter</button>
    @if($filtered)<a href="{{ route('batches.index') }}">Clear</a>@endif
</form>

<div class="tbl-scroll">
    <table class="tbl">
        <thead>
        <tr>
            <th>Batch</th>
            <th>Period</th>
            <th>Status</th>
            <th class="hide-sm">Received</th>
            <th class="num">Differences</th>
        </tr>
        </thead>
        <tbody>
        @forelse($batches as $batch)
            <tr class="row" onclick="location.href='{{ route('batches.show', $batch) }}'">
                <td>
                    <a class="name" href="{{ route('batches.show', $batch) }}">
                        <span class="ficon"><x-icon name="file" /></span>
                        <span>Batch {{ $batch->batch_no }}<small>{{ $batch->original_filename ?? 'Awaiting file' }}</small></span>
                    </a>
                </td>
                <td class="mute">{{ $period($batch) }}</td>
                <td>
                    <span class="pill {{ $batch->status->color() }}">{{ $batch->status->label() }}</span>
                    @if($batch->reviewed_at)<span class="pill grey">Reviewed</span>@endif
                </td>
                <td class="hide-sm mute">{{ ($batch->received_at ?? $batch->created_at)->format('d M Y, H:i') }}</td>
                <td class="num">{{ $batch->status->value === 'pending' ? '—' : $batch->failedChecks() }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="mute" style="height:90px;text-align:center">No batches found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $batches->links() }}
@endsection