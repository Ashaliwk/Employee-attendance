@extends('backend.layout')
@section('backend_content')
<div class="bar mb-4">
    <h1>Admin panel</h1>
    <form class="d-flex flex-wrap gap-2" method="get">
        <input type="date" class="form-control w-auto" value="{{ $day }}" max="{{ today()->toDateString() }}" name="day" aria-label="View date" required>
        <button class="btn btn-light border bg-white">View</button>
        <a class="btn btn-primary" href="{{ route('attendance',['day'=>$day]) }}"><i class="bi bi-calendar2-check"></i> Mark attendance</a>
    </form>
</div>
<div class="row row-cols-2 row-cols-xl-4 g-3 mb-4">
    @foreach([['Employees','people',$roster->count(),'attendance'],['Present','person-check',$marks->where('status','Present')->count(),'attendance'],['Late arrivals','clock',$marks->where('status','Late')->count(),'attendance'],['Absent','person-x',$marks->where('status','Absent')->count(),'attendance']] as [$label,$icon,$value,$target])
    <div class="col"><a class="card metric tone-{{ $loop->index }}" href="{{ route($target,['day'=>$day]) }}"><span><i class="bi bi-{{ $icon }}"></i>{{ $label }}</span><b>{{ $value }}</b></a></div>
    @endforeach
</div>
<div class="row g-4">
    <div class="col-lg-7">
        <section class="card p-4">
            <div class="bar mb-3">
                <h2>Staff access</h2><a class="btn btn-primary" href="{{ route('backend.employees') }}"><i class="bi bi-person-plus"></i> Add employee</a>
            </div>
            @foreach($users as $u)
            <div class="bar border-top py-3">
                <a class="profile" href="{{ route('attendance',['person'=>$u->id,'day'=>$day]) }}"><span class="avatar">{{ mb_strtoupper(collect(explode(' ',trim($u->name)))->take(2)->map(fn($n)=>mb_substr($n,0,1))->join('')) }}</span><span>{{ $u->name }}<small>{{ $u->department }} · {{ $u->email }}</small></span></a>
                <span class="pill tone-{{ $u->active?1:4 }}">{{ !$u->active?'Inactive':($u->admin?'Admin':'Employee') }}</span>
                <a href="{{ route('backend.employees',['edit'=>$u->id]) }}">Edit</a>
            </div>
            @endforeach
        </section>
    </div>
    <div class="col-lg-5 stack align-self-start">
        <section class="card p-4 stack">
            <h2>Task submissions</h2>
            <form method="post" class="stack" action="{{ url('backend/settings') }}">@csrf
                <label>Daily deadline (Pakistan time)<input type="time" name="deadline" value="{{ $deadline }}" class="form-control" required></label>
                <small>Employees can add and edit today’s tasks through the selected minute.</small>
                <button class="btn btn-primary">Save deadline</button>
            </form>
        </section>
        <section class="card p-4 stack">
            <h2>Review work</h2>
            @foreach([['backend.tasks','Daily tasks completed',$complete.' / '.$tasks->count()],['reports','Reports this month',$reports->count()],['backend.messages','Pending messages',$pending]] as [$to,$label,$n])
            <a class="bar border-top pt-3" href="{{ route($to,['day'=>$day]) }}">{{ $label }}<strong>{{ $n }}</strong></a>
            @endforeach
            <a class="btn btn-primary" href="{{ route('backend.report') }}"><i class="bi bi-clipboard-data"></i> View attendance report</a>
            <a class="btn btn-outline-secondary" href="{{ route('backend.export',['day'=>$day]) }}">Export daily CSV · {{ $day }}</a>
        </section>
    </div>
</div>
<section class="card p-4 stack mt-4">
    <div class="bar">
        <div>
            <h2>Submitted daily tasks · {{ $date->format('M j, Y') }}</h2>
            <small>{{ $complete }} / {{ $tasks->count() }} completed</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('backend.tasks.export',['day'=>$day]) }}"><i class="bi bi-download"></i> Save tasks CSV</a>
            <a class="btn btn-primary" href="{{ route('backend.tasks',['day'=>$day]) }}"><i class="bi bi-list-check"></i> Manage tasks</a>
        </div>
    </div>
    @forelse($tasks as $t)
    @include('backend.task-item', ['redirectTo' => 'dashboard'])
    @empty
    <p class="muted mb-0">No daily tasks submitted for this date.</p>
    @endforelse
</section>
<section class="card p-4 stack mt-4">
    <div class="bar">
        <div>
            <h2>Recent employee messages</h2>
            <small>Private messages visible only to administrators</small>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('backend.messages') }}"><i class="bi bi-envelope"></i> View all messages</a>
    </div>
    @forelse($messages as $m)
    <div class="border-top pt-3">
        <div class="bar">
            <strong>{{ $users[$m->user_id]->name ?? 'Employee' }}</strong>
            <span class="pill tone-{{ $m->status==='Pending'?2:($m->status==='Declined'?3:1) }}">{{ $m->status }}</span>
        </div>
        <small>{{ $m->category }} · {{ $m->day }} · Sent {{ $m->created_at }}</small>
        <p class="copy mb-1">{{ $m->body }}</p>
        <a href="{{ route('backend.messages') }}#m{{ $m->id }}">Open &amp; review</a>
    </div>
    @empty
    <p class="muted mb-0">No employee messages yet.</p>
    @endforelse
</section>
@endsection
