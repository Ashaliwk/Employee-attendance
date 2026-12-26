@extends('frontend.base')
@section('body')
<main class="login">
    <div class="signin">
        <div class="brand"><img src="{{ asset('images/gmet-logo.jpg') }}" alt="GMET logo" class="brand-logo"> GMET</div>
        <div class="card p-4 p-sm-5">
            <h1>Office sign-in</h1>
            <p class="text-secondary mb-4">Attendance, daily tasks and weekly reports</p>
            @include('frontend.alerts')
            <form method="post" action="{{ url('/login') }}" class="stack">
                @csrf
                <label>Work email<input autofocus class="form-control" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required></label>
                <label>Password<input class="form-control" type="password" name="password" autocomplete="current-password" required></label>
                <button class="btn btn-primary">Sign in</button>
            </form>
            <small class="mt-4 text-secondary">Contact your administrator for access or a password reset.</small>
        </div>
    </div>
</main>
@endsection
