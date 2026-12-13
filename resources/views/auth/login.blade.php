@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<h1 class="brand"><x-icon name="logo" /> Recon</h1>
<p>Sign in to continue</p>
<form method="POST" action="{{ route('login') }}">
    @csrf
    <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autofocus>
    <input type="password" name="password" placeholder="Password" required>
    <button class="btn">Sign in</button>
</form>
@endsection