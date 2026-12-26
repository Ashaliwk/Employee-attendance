@php
$steps=['Completed','In progress','Pending'];
$time=fn($v)=>$v?date('g:i A',strtotime($v)):'—';
$timeline = ($t->start_time || $t->end_time)
    ? trim(($t->start_time ? $time($t->start_time) : 'Start') . ' – ' . ($t->end_time ? $time($t->end_time) : 'End'))
    : null;
$attExt = $t->attachment_path ? strtolower(pathinfo($t->attachment_path, PATHINFO_EXTENSION)) : '';
$isImage = in_array($attExt, ['jpg','jpeg','png','gif','webp'], true);
@endphp
<div class="border-top pt-3">
    <div class="bar">
        <span class="d-flex flex-wrap align-items-center gap-2">
            <strong>{{ $users[$t->user_id]->name ?? 'Employee' }}</strong>
            <small>{{ $users[$t->user_id]->department ?? '' }}</small>
            @if($timeline)<span class="pill tone-0"><i class="bi bi-clock me-1"></i>{{ $timeline }}</span>@endif
        </span>
        <span class="pill tone-{{ [1,0,4][array_search($t->status,$steps)] }}">{{ $t->status }}</span>
    </div>
    <p class="copy">{{ $t->title }}</p>
    @if($t->attachment_path)
    <div class="mb-2">
        <a href="{{ url('tasks/'.$t->id.'/attachment') }}"><i class="bi bi-{{ $isImage?'file-earmark-image':($attExt==='pdf'?'file-earmark-pdf':'file-earmark-word') }}"></i> {{ $t->attachment_name ?: 'Download attachment' }}</a>
        @if($isImage)
        <a href="{{ url('tasks/'.$t->id.'/attachment') }}"><img src="{{ url('tasks/'.$t->id.'/attachment?preview=1') }}" alt="{{ $t->attachment_name }}" class="task-thumb"></a>
        @endif
    </div>
    @endif
    <details>
        <summary>Edit / save task</summary>
        <form class="stack mt-3" method="post" action="{{ url('backend/tasks') }}" enctype="multipart/form-data">@csrf
            <input type="hidden" name="id" value="{{ $t->id }}">
            <input type="hidden" name="redirect_to" value="{{ $redirectTo ?? 'tasks' }}">
            <label>Employee
                <select name="user_id" class="form-select" required>
                    @foreach($users as $u)<option value="{{ $u->id }}" @selected($t->user_id==$u->id)>{{ $u->name }}</option>@endforeach
                </select>
            </label>
            <label>Date<input type="date" name="day" class="form-control" value="{{ $t->day }}" required></label>
            <div class="row g-2">
                <div class="col-6"><label>Start time<input type="time" name="start_time" class="form-control" value="{{ $t->start_time }}"></label></div>
                <div class="col-6"><label>End time<input type="time" name="end_time" class="form-control" value="{{ $t->end_time }}"></label></div>
            </div>
            <textarea name="title" aria-label="Description" class="form-control" required maxlength="800">{{ $t->title }}</textarea>
            <select name="status" class="form-select" aria-label="Progress">@foreach($steps as $s)<option @selected($t->status===$s)>{{ $s }}</option>@endforeach</select>
            <label>Replace attachment (optional)<input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp"></label>
            <button class="btn btn-primary">Save changes</button>
        </form>
    </details>
</div>
