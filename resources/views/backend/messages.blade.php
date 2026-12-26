@extends('backend.layout')
@section('backend_content')
<div class="bar mb-4">
    <h1>Employee messages</h1>
    <form class="d-flex flex-wrap gap-2" method="get" action="{{ route('backend.messages') }}">
        <select class="form-select w-auto" name="person" aria-label="Filter employee">
            <option value="">All employees</option>
            @foreach($users as $u)<option value="{{ $u->id }}" @selected($person==$u->id)>{{ $u->name }}</option>@endforeach
        </select>
        <button class="btn btn-light border bg-white">View</button>
    </form>
</div>
<section class="card p-4 stack">
    <div class="bar">
        <h2>Admin inbox</h2>
        <small>{{ $pending }} pending · visible only to administrators</small>
    </div>
    @forelse($messages as $m)
    <article class="border-top pt-3" id="m{{ $m->id }}">
        <div class="bar">
            <strong>{{ $users[$m->user_id]->name ?? 'Employee' }}</strong>
            <span class="pill tone-{{ $m->status==='Pending'?2:($m->status==='Declined'?3:1) }}">{{ $m->status }}</span>
        </div>
        <small>{{ $m->category }} · {{ $m->day }} · Sent {{ $m->created_at }}</small>
        <p class="copy">{{ $m->body }}</p>
        @if($m->reviewer)
        <div class="bg-light p-3 mb-3 rounded">
            <strong>{{ $users[$m->reviewer]->name ?? 'Administrator' }}</strong> · {{ $m->updated_at }}
            <div class="copy">{{ $m->reply }}</div>
        </div>
        @endif
        <details>
            <summary>Review request</summary>
            <form method="post" action="{{ url('backend/messages/'.$m->id) }}" class="stack mt-3">@csrf
                <select name="status" class="form-select" aria-label="Decision">
                    @foreach(['Acknowledged','Approved','Declined'] as $s)
                    <option @selected($m->status===$s)>{{ $s }}</option>
                    @endforeach
                </select>
                <textarea class="form-control" name="reply" aria-label="Reply" placeholder="Optional reply" maxlength="1200">{{ $m->reply }}</textarea>
                <small>Approval leaves the attendance register unchanged.</small>
                <button class="btn btn-primary">Save response</button>
            </form>
        </details>
    </article>
    @empty
    <p class="muted mb-0">No messages yet.</p>
    @endforelse
</section>
@endsection
