@extends('backend.layout')
@section('backend_content')
@php $steps=['Completed','In progress','Pending']; @endphp
<div class="bar mb-4">
    <h1>Daily tasks</h1>
    <form class="d-flex flex-wrap gap-2" method="get" action="{{ route('backend.tasks') }}">
        <select class="form-select w-auto" name="person" aria-label="Filter employee">
            <option value="">All employees</option>
            @foreach($users as $u)<option value="{{ $u->id }}" @selected($person==$u->id)>{{ $u->name }}</option>@endforeach
        </select>
        <input type="date" class="form-control w-auto" value="{{ $day }}" name="day" aria-label="View date" required>
        <button class="btn btn-light border bg-white">View</button>
        <a class="btn btn-primary" href="{{ route('backend.tasks.export',['day'=>$day,'person'=>$person ?: null]) }}"><i class="bi bi-download"></i> Export CSV</a>
    </form>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <section class="card p-4 stack">
            <h2>Insert daily task</h2>
            <small>Assign or record a task with a timeline and optional attachment.</small>
            <form method="post" class="stack" action="{{ url('backend/tasks') }}" enctype="multipart/form-data">@csrf
                <input type="hidden" name="redirect_to" value="tasks">
                <label>Employee
                    <select name="user_id" class="form-select" required>
                        @foreach($users->where('active',true) as $u)
                        <option value="{{ $u->id }}" @selected(($person ?: $me->id)==$u->id)>{{ $u->name }} ({{ $u->department }})</option>
                        @endforeach
                    </select>
                </label>
                <label>Date<input type="date" name="day" class="form-control" value="{{ $day }}" required></label>
                <div class="row g-2">
                    <div class="col-6"><label>Start time<input type="time" name="start_time" class="form-control"></label></div>
                    <div class="col-6"><label>End time<input type="time" name="end_time" class="form-control"></label></div>
                </div>
                <label>Description<textarea required maxlength="800" class="form-control" rows="4" name="title"></textarea></label>
                <label>Progress<select name="status" class="form-select">@foreach(array_reverse($steps) as $s)<option>{{ $s }}</option>@endforeach</select></label>
                <label>Attachment (optional)<input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp"></label>
                <small>PDF, Word (.doc/.docx), or image (JPG, PNG, GIF, WEBP), up to 10 MB.</small>
                <button class="btn btn-primary">Save task</button>
            </form>
        </section>
    </div>
    <div class="col-lg-8">
        <section class="card p-4 stack">
            <div class="bar">
                <h2>{{ $date->format('D, M j, Y') }}</h2>
                <strong>{{ $complete }} / {{ $tasks->count() }} complete</strong>
            </div>
            @forelse($tasks as $t)
            @include('backend.task-item', ['redirectTo' => 'tasks'])
            @empty
            <p class="muted mb-0">No tasks submitted for this date.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
