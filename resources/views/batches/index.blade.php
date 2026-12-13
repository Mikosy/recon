@extends('layouts.app')
@section('title', 'Batches')
@section('content')
@php
    $user      = auth()->user();
    $canCreate = $user->hasPermission(\App\Enums\Permission::CreateBatch) && $user->hasPermission(\App\Enums\Permission::UploadFile);
    $filtered  = request()->hasAny(['q', 'status', 'from', 'to']);
    $heading   = ['matched' => 'Matched', 'flagged' => 'Flagged', 'pending' => 'Pending'][request('status')] ?? null;
    $period    = fn ($b) => $b->start_date->isSameDay($b->end_date)
        ? $b->start_date->format('d M Y')
        : $b->start_date->format('d M') . ' – ' . $b->end_date->format('d M Y');
    $initials  = fn ($name) => collect(explode(' ', (string) $name))->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
@endphp

<div class="title">
    <h1>{{ $heading ? $heading . ' batches' : 'Batches' }}</h1>
    @if($canCreate)
        <button type="button" class="icon-btn" title="Upload New File" onclick="document.getElementById('upload-new').showModal()"><x-icon name="upload" /></button>
    @endif
</div>

@if($attention->isNotEmpty())
    <h4 class="section">Needs attention</h4>
    <div class="cards">
        @foreach($attention as $i => $b)
            <a class="fcard {{ $i === 0 ? 'on' : '' }}" href="{{ route('batches.show', $b) }}">
                <small>Flagged · {{ number_format($b->issue_count) }} rows</small>
                <strong>{{ $b->batch_no }}</strong>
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
            <th>Name</th>
            <th class="hide-sm">Created by</th>
            <th>Period</th>
            <th>Status</th>
            <th class="num">Flagged rows</th>
        </tr>
        </thead>
        <tbody>
        @forelse($batches as $batch)
            <tr class="row" onclick="location.href='{{ route('batches.show', $batch) }}'">
                <td>
                    <a class="name" href="{{ route('batches.show', $batch) }}">
                        <span class="ficon"><x-icon name="file" /></span>
                        <span>{{ $batch->batch_no }}<small>{{ $batch->original_filename ?? 'No file yet' }}</small></span>
                    </a>
                </td>
                <td class="hide-sm">
                    <span class="by"><span class="avatar mini">{{ $initials($batch->creator?->name) }}</span>{{ $batch->creator?->name }}</span>
                </td>
                <td class="mute">{{ $period($batch) }}</td>
                <td><span class="pill {{ $batch->status->color() }}">{{ $batch->status->label() }}</span></td>
                <td class="num">{{ number_format($batch->issue_count) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="mute" style="height:90px;text-align:center">No batches found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $batches->links() }}
@endsection