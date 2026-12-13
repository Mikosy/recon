<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Recon') · Recon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/recon.css') }}">
</head>
<body class="{{ auth()->check() ? '' : 'is-guest' }}">
@auth
    @php
        $user      = auth()->user();
        $canCreate = $user->hasPermission(\App\Enums\Permission::CreateBatch) && $user->hasPermission(\App\Enums\Permission::UploadFile);
        $c         = $navCounts ?? collect();
        $matched   = $c['matched'] ?? 0;
        $flagged   = $c['flagged'] ?? 0;
        $pending   = $c['pending'] ?? 0;
        $total     = $c->sum();
        $verified  = $matched + $flagged;
        $rate      = $verified ? (int) round($matched / $verified * 100) : 0;
        $waiting   = $total ? (int) round($pending / $total * 100) : 0;
        $status    = (string) request('status');
        $onList    = request()->routeIs('batches.index');
    @endphp

    <input type="checkbox" id="nav-toggle" aria-hidden="true">

    <div class="app">
        <header class="topbar">
            <label for="nav-toggle" class="burger" aria-label="Menu"><x-icon name="menu" /></label>

            <a class="logo" href="{{ route('batches.index') }}"><x-icon name="logo" /> <span>Recon</span></a>

            <form class="searchbox" method="GET" action="{{ route('batches.index') }}">
                <x-icon name="search" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search batches or files...">
            </form>

            <details class="who">
                <summary>
                    <span>{{ $user->name }}</span>
                    <span class="avatar">{{ collect(explode(' ', $user->name))->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('') }}</span>
                </summary>
                <div class="menu">
                    <p>{{ $user->email }} · {{ $user->role->label() }}</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"><x-icon name="logout" /> Log out</button>
                    </form>
                </div>
            </details>
        </header>

        <div class="body">
            <aside class="side">
                @if($canCreate)
                    <!-- <button type="button" class="btn-upload" onclick="document.getElementById('nav-toggle').checked=false;document.getElementById('upload-new').showModal()">Upload New File</button> -->
                @endif

                <nav>
                    <a href="{{ route('batches.index') }}" class="{{ $onList && $status === '' ? 'on' : '' }}"><x-icon name="layers" /> All batches <em>{{ $total }}</em></a>
                    <a href="{{ route('batches.index', ['status' => 'matched']) }}" class="{{ $onList && $status === 'matched' ? 'on' : '' }}"><x-icon name="check" /> Matched <em>{{ $matched }}</em></a>
                    <a href="{{ route('batches.index', ['status' => 'flagged']) }}" class="{{ $onList && $status === 'flagged' ? 'on' : '' }}"><x-icon name="alert" /> Flagged <em>{{ $flagged }}</em></a>
                    <a href="{{ route('batches.index', ['status' => 'pending']) }}" class="{{ $onList && $status === 'pending' ? 'on' : '' }}"><x-icon name="clock" /> Pending <em>{{ $pending }}</em></a>
                </nav>

                <div class="meters">
                    <h6>Overview</h6>
                    <div class="meter">
                        <b>Match rate</b>
                        <i><u style="width:{{ $rate }}%"></u></i>
                        <small>{{ $matched }} of {{ $verified }} verified batches matched</small>
                    </div>
                    <div class="meter">
                        <b>Awaiting files</b>
                        <i><u style="width:{{ $waiting }}%"></u></i>
                        <small>{{ $pending }} of {{ $total }} batches pending</small>
                    </div>
                </div>
            </aside>

            <main class="main">
                @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
                @if($errors->any())
                    <div class="errors">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <label for="nav-toggle" class="scrim" aria-hidden="true"></label>

    @if($canCreate)
        <dialog id="upload-new">
            <form method="POST" action="{{ route('batches.store') }}" enctype="multipart/form-data">
                @csrf
                <h3>Upload New File</h3>
                <p>A batch is created automatically. Dates are read from the file unless you set them.</p>
                <label>CSV or Excel file <input type="file" name="file" accept=".xlsx,.csv,.txt" required></label>
                <div class="row2">
                    <label>Start date (optional) <input type="date" name="start_date"></label>
                    <label>End date (optional) <input type="date" name="end_date"></label>
                </div>
                <div class="actions">
                    <button type="button" class="btn ghost" onclick="this.closest('dialog').close()">Cancel</button>
                    <button class="btn">Upload</button>
                </div>
            </form>
        </dialog>
    @endif
@else
    <main class="login">
        @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
        @if($errors->any())
            <div class="errors">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        @endif
        @yield('content')
    </main>
@endauth
</body>
</html>