@extends('frontend.base')
@section('body')
@php
$links=['dashboard'=>['Overview','grid'],'attendance'=>['Attendance','calendar2-check'],'tasks'=>['Daily tasks','list-check'],'reports'=>['Weekly reports','file-earmark-text'],'messages'=>['Messages','envelope'],'account'=>['My account','person-circle']];
$initials=fn($name)=>mb_strtoupper(collect(explode(' ',trim($name)))->take(2)->map(fn($n)=>mb_substr($n,0,1))->join(''));
$time=fn($v)=>$v?date('g:i A',strtotime($v)):'—';
$statuses=['Present','Late','Absent'];
$statusTones=['Present'=>1,'Late'=>2,'Absent'=>3,'Unmarked'=>4];
$steps=['Completed','In progress','Pending'];
$complete=$tasks->where('status','Completed')->count();
$percent=$tasks->count()?round(100*$complete/$tasks->count()):0;
$partial=$tasks->count()?round(100*$tasks->where('status','!=','Pending')->count()/$tasks->count()):0;
@endphp
<aside class="offcanvas-lg offcanvas-start" id="side" tabindex="-1" aria-label="Office navigation">
    <div class="offcanvas-body flex-column">
        <div class="brand"><img src="{{ asset('images/gmet-logo.jpg') }}" alt="GMET logo" class="brand-logo"> GMET <button class="btn-close btn-close-white d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#side" aria-label="Close"></button></div>
        <nav class="nav flex-column">
            <small>Workspace</small>
            @foreach($links as $key=>[$label,$icon])
            <a class="nav-link {{ $key===$page?'active':'' }}" href="{{ route($key) }}"><i class="bi bi-{{ $icon }}"></i>{{ $label }}
                @if($key==='messages' && $pending)<span class="badge ms-auto">{{ $pending }}</span>@endif
            </a>
            @endforeach
        </nav>
        <form method="post" action="{{ url('/logout') }}" class="mt-auto pt-4">@csrf<button class="nav-link w-100"><i class="bi bi-box-arrow-left"></i>Sign out</button></form>
    </div>
</aside>
<main class="workspace">
    <header class="d-flex align-items-center gap-3">
        <button class="btn d-lg-none p-0" data-bs-toggle="offcanvas" data-bs-target="#side" aria-label="Menu"><i class="bi bi-list fs-4"></i></button>
        <span class="d-none d-sm-inline text-secondary">Workspace <i class="bi bi-chevron-right ms-2"></i></span>
        <strong>{{ $links[$page][0] }}</strong>
        @if($admin)<a class="ms-auto position-relative text-dark" href="{{ route('messages') }}" aria-label="Messages"><i class="bi bi-bell fs-5"></i>@if($pending)<span class="dot"></span>@endif</a>@endif
        <a href="{{ route('account') }}" class="profile {{ $admin?'border-start ps-3':'ms-auto' }}"><span class="avatar">{{ $initials($me->name) }}</span><span class="d-none d-sm-inline">{{ $me->name }}<small>{{ $admin?'Administrator':'Employee' }}</small></span></a>
    </header>
    <div class="content">
        @include('frontend.alerts')
        <div class="bar mb-4">
            <h1>{{ $page==='dashboard'?'Attendance overview':$links[$page][0] }}</h1>
            @if(!in_array($page,['messages','account']))
            <form class="d-flex flex-wrap gap-2" method="get">
                @if($admin && in_array($page,['attendance','tasks','reports']))
                <select class="form-select w-auto" name="person" aria-label="Filter employee">
                    <option value="">All employees</option>
                    @foreach($users as $u)<option value="{{ $u->id }}" @selected($person==$u->id)>{{ $u->name }}</option>@endforeach
                </select>
                @endif
                <input type="date" class="form-control w-auto" value="{{ $day }}" @if($page!=='tasks') max="{{ today()->toDateString() }}" @endif name="day" aria-label="View date" required>
                <button class="btn btn-light border bg-white">View</button>
                @if($admin && $page==='dashboard')
                <a class="btn btn-primary" href="{{ route('attendance',['day'=>$day]) }}"><i class="bi bi-calendar2-check"></i> Mark attendance</a>
                @elseif($admin && $page==='attendance')
                <a class="btn btn-primary" href="{{ route('backend.export',['day'=>$day]) }}"><i class="bi bi-download"></i> All staff CSV</a>
                @endif
            </form>
            @endif
        </div>
        @if($page==='dashboard')
        <div class="row row-cols-2 row-cols-xl-4 g-3 mb-4">
            @foreach([[$admin?'Employees':'My attendance','people',$admin?$roster->count():($marks->first()->status??'Unmarked'),'attendance'],['Present','person-check',$marks->where('status','Present')->count(),'attendance'],['Late arrivals','clock',$marks->where('status','Late')->count(),'attendance'],['Absent','person-x',$marks->where('status','Absent')->count(),'attendance']] as [$label,$icon,$value,$target])
            <div class="col"><a class="card metric tone-{{ $loop->index }}" href="{{ route($target,['day'=>$day]) }}"><span><i class="bi bi-{{ $icon }}"></i>{{ $label }}</span><b>{{ $value }}</b></a></div>
            @endforeach
        </div>
        <div class="row g-4">
            <div class="col-xl-8">@include('frontend.register')</div>
            <div class="col-xl-4 stack align-self-start">
                <section class="card p-3 p-sm-4">
                    <div class="bar">
                        <h2>Task progress</h2><a href="{{ route('tasks',['day'=>$day]) }}">View all</a>
                    </div>
                    <div class="d-flex align-items-center gap-3 my-4">
                        <div class="ring" style="--done:{{ $percent }}%;--partial:{{ $partial }}%">
                            <div>{{ $percent }}%<small>Completed</small></div>
                        </div>
                        <div class="flex-grow-1">
                            @foreach($steps as $s)<div class="bar my-2"><span><i class="bi bi-circle-fill step-{{ $loop->index }}"></i> {{ $s }}</span><strong>{{ $tasks->where('status',$s)->count() }}</strong></div>@endforeach
                        </div>
                    </div>
                    <div class="bar border-top pt-3"><span><i class="bi bi-clock"></i> Task deadline</span><strong>{{ $time($deadline) }} PKT</strong></div>
                </section>
                @if($admin)
                <section class="card p-4">
                    <div class="bar">
                        <h2>Recent messages</h2><a href="{{ route('messages') }}">View all</a>
                    </div>
                    @forelse($messages->take(3) as $msg)
                    <a class="bar border-top pt-3 mt-3" href="{{ route('messages') }}#m{{ $msg->id }}"><span>{{ $users[$msg->user_id]->name }}<small>{{ $msg->category }}</small></span><small>{{ $msg->status }}</small></a>
                    @empty<p class="muted mt-3 mb-0">No messages yet.</p>@endforelse
                </section>
                @endif
            </div>
        </div>
        @elseif($page==='attendance')
        @include('frontend.register')
        @if($person)
        <section class="card p-4 mt-4">
            <h2>{{ $users[$person]->name }} · {{ $date->format('F Y') }}</h2>
            <p class="mt-2">Tasks completed {{ $monthly->where('status','Completed')->count() }} / {{ $monthly->count() }} · Reports {{ $reports->count() }}</p>
            @forelse($history->sortByDesc('day') as $h)
            <div class="bar py-2 border-top"><a href="{{ route('attendance',['day'=>$h->day,'person'=>$person]) }}">{{ $h->day }}</a><span class="pill tone-{{ $statusTones[$h->status]??4 }}">{{ $h->status }}</span></div>
            @empty<p>No entries for this month.</p>@endforelse
        </section>
        @endif
        @if($admin)
        <section class="card p-4 mt-4">
            <h2>Change history · {{ $date->format('M j, Y') }}</h2>
            @forelse($changes as $h)
            <div class="bar border-top pt-3 mt-3"><strong>{{ $users[$h->user_id]->name }}</strong><span class="pill tone-{{ $statusTones[$h->status]??4 }}">{{ $h->status }}</span><small>{{ $users[$h->actor]->name }} · {{ $h->created_at }} PKT</small></div>
            @empty<p class="muted mt-2">No changes recorded.</p>@endforelse
        </section>
        @endif
        @else
        @include('frontend.work')
        @endif
    </div>
</main>
@endsection
