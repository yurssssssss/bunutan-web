@extends('layouts.app')

@section('title', 'Organizer · Bunutan')

@section('content')
<div class="wrap">
    <section class="card stack login-card">
        <div class="login-badge" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="26" height="26"><rect x="4" y="11" width="16" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </div>
        <h1>Para sa organizer</h1>

        @if (! $configured)
            <p class="center error">Wala pang password. Ilagay ang <code>ROULETTE_ORGANIZER_PASSWORD</code> sa <code>.env</code> file, saka i-refresh ang page.</p>
        @else
            <form class="stack" method="POST" action="{{ route('organizer.login.submit') }}">
                @csrf
                <input type="password" name="password" id="password" placeholder="Password" aria-label="Password" autofocus required>
                @error('password') <p class="msg">{{ $message }}</p> @enderror
                <button class="primary" type="submit">Pumasok</button>
            </form>
        @endif

        <p class="center"><a class="link" href="{{ route('roulette') }}">Bumalik sa bunutan</a></p>
    </section>
</div>
@endsection
