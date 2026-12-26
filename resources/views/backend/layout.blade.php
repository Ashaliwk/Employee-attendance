@extends('frontend.base')
@section('body')
@php
$backendLinks=[
    'dashboard'=>['Admin panel','shield-check','backend.dashboard'],
    'tasks'=>['Daily tasks','list-check','backend.tasks'],
    'report'=>['Attendance report','clipboard-data','backend.report'],
    'messages'=>['Messages','envelope','backend.messages'],
    'employees'=>['Employees','people','backend.employees'],
];
$initials=fn($name)=>mb_strtoupper(collect(explode(' ',trim($name)))->take(2)->map(fn($n)=>mb_substr($n,0,1))->join(''));
$time=fn($v)=>$v?date('g:i A',strtotime($v)):'—';
$statuses=['Present','Late','Absent'];
@endphp
<aside class="offcanvas-lg offcanvas-start" id="side" tabindex="-1" aria-label="Backend navigation">
    <div class="offcanvas-body flex-column">
        <div class="brand"><img src="{{ asset('images/gmet-logo.jpg') }}" alt="GMET logo" class="brand-logo"> GMET <button class="btn-close btn-close-white d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#side" aria-label="Close"></button></div>
        <nav class="nav flex-column">
            <small>Backend management</small>
            @foreach($backendLinks as $key=>[$label,$icon,$routeName])
            <a class="nav-link {{ $key===$page?'active':'' }}" href="{{ route($routeName) }}"><i class="bi bi-{{ $icon }}"></i>{{ $label }}
                @if($key==='messages' && $pending)<span class="badge ms-auto">{{ $pending }}</span>@endif
            </a>
            @endforeach
            <small>Frontend</small>
            <a class="nav-link" href="{{ route('dashboard') }}"><i class="bi bi-grid"></i>Office workspace</a>
            <a class="nav-link" href="{{ route('tasks') }}"><i class="bi bi-list-check"></i>Daily tasks</a>
        </nav>
        <form method="post" action="{{ url('/logout') }}" class="mt-auto pt-4">@csrf<button class="nav-link w-100"><i class="bi bi-box-arrow-left"></i>Sign out</button></form>
    </div>
</aside>
<main class="workspace">
    <header class="d-flex align-items-center gap-3">
        <button class="btn d-lg-none p-0" data-bs-toggle="offcanvas" data-bs-target="#side" aria-label="Menu"><i class="bi bi-list fs-4"></i></button>
        <span class="d-none d-sm-inline text-secondary">Backend <i class="bi bi-chevron-right ms-2"></i></span>
        <strong>{{ $backendLinks[$page][0] }}</strong>
        <a class="ms-auto position-relative text-dark" href="{{ route('backend.messages') }}" aria-label="Messages"><i class="bi bi-bell fs-5"></i>@if($pending)<span class="dot"></span>@endif</a>
        <a href="{{ route('account') }}" class="profile border-start ps-3"><span class="avatar">{{ $initials($me->name) }}</span><span class="d-none d-sm-inline">{{ $me->name }}<small>Administrator</small></span></a>
    </header>
    <div class="content">
        @include('frontend.alerts')
        @yield('backend_content')
    </div>
</main>
@endsection
