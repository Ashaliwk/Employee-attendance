@if($page==='account')
<form action="{{ url('account') }}" method="post" class="card p-4 stack narrow">
    @csrf
    <h2>{{ $me->name }}</h2><small>{{ $me->email }} · {{ $me->department }}</small>
    <label>Current password<input type="password" name="current_password" autocomplete="current-password" required class="form-control"></label>
    <label>New password<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required class="form-control"></label>
    <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" required class="form-control"></label>
    <button class="btn btn-primary">Change password</button>
</form>
@else
<div class="row g-4">
    <div class="col-lg-4">
        @if($page==='tasks')
        <section class="card p-4 stack">
            @if($admin)
            <h2>Insert daily task</h2>
            <small>Assign a daily task with an optional timeline and file.</small>
            <form method="post" class="stack" action="{{ url('backend/tasks') }}" enctype="multipart/form-data">@csrf
                <input type="hidden" name="redirect_to" value="frontend">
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
            @else
            <h2>My daily task</h2>
            <small>Daily deadline {{ $time($deadline) }} PKT</small>
            @if($open)
            <form method="post" class="stack" action="{{ route('tasks') }}" enctype="multipart/form-data">@csrf
                <label>Description<textarea required maxlength="800" class="form-control" rows="4" name="title"></textarea></label>
                <div class="row g-2">
                    <div class="col-6"><label>Start time<input type="time" name="start_time" class="form-control"></label></div>
                    <div class="col-6"><label>End time<input type="time" name="end_time" class="form-control"></label></div>
                </div>
                <label>Progress<select name="status" class="form-select">@foreach(array_reverse($steps) as $s)<option>{{ $s }}</option>@endforeach</select></label>
                <label>Attachment (optional)<input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp"></label>
                <small>Optional PDF, Word (.doc/.docx), or image (JPG, PNG, GIF, WEBP), up to 10 MB.</small>
                <button class="btn btn-primary">Add task</button>
            </form>
            @elseif(!$date->isToday())<a href="{{ route('tasks') }}">Go to today’s tasks</a>
            @else<p class="mb-0">Today’s submission window has closed.</p>@endif
            @endif
        </section>
        @elseif($page==='reports')
        <form method="post" action="{{ route('reports') }}" enctype="multipart/form-data" class="card p-4 stack">
            @csrf<h2>Upload my report</h2>
            <label>Week containing<input class="form-control" type="date" name="day" value="{{ $day }}" max="{{ today()->toDateString() }}" required></label>
            <label>Report file<input type="file" class="form-control" name="file" required accept=".pdf,.doc,.docx"></label>
            <small>PDF or Word, up to 10 MB. Reports are filed under the Monday of the selected week.</small>
            <button class="btn btn-primary">Upload report</button>
        </form>
        @else
        <form method="post" action="{{ route('messages') }}" class="card p-4 stack">
            @csrf<h2>Message administrators</h2>
            @if(!$admin)<small>Sent queries are visible only to administrators until they reply.</small>@endif
            <label>Subject<select name="category" class="form-select">
                    <option>Leave request</option>
                    <option>Late arrival</option>
                    <option>General</option>
                </select></label>
            <label>Relevant date<input class="form-control" type="date" name="day" value="{{ today()->toDateString() }}" required></label>
            <label>Message<textarea class="form-control" name="body" rows="5" required maxlength="2500"></textarea></label>
            <button class="btn btn-primary">Send message</button>
        </form>
        @endif
    </div>
    <div class="col-lg-8">
        <section class="card p-4 stack">
            @if($page==='tasks')
            <div class="bar">
                <h2>{{ $date->format('D, M j') }}</h2><strong>{{ $complete }} / {{ $tasks->count() }} complete</strong>
            </div>
            @forelse($tasks as $t)
            @php
            $timeline = ($t->start_time || $t->end_time)
                ? trim(($t->start_time ? $time($t->start_time) : 'Start') . ' – ' . ($t->end_time ? $time($t->end_time) : 'End'))
                : null;
            $attExt = $t->attachment_path ? strtolower(pathinfo($t->attachment_path, PATHINFO_EXTENSION)) : '';
            $isImage = in_array($attExt, ['jpg','jpeg','png','gif','webp'], true);
            @endphp
            <div class="border-top pt-3">
                <div class="bar">
                    <span class="d-flex flex-wrap align-items-center gap-2">
                        <strong>{{ $users[$t->user_id]->name }}</strong>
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
                @if($admin)
                <details>
                    <summary>Edit task</summary>
                    <form class="stack mt-3" method="post" action="{{ url('backend/tasks') }}" enctype="multipart/form-data">@csrf
                        <input type="hidden" name="id" value="{{ $t->id }}">
                        <input type="hidden" name="redirect_to" value="frontend">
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
                @elseif($open && $me->id==$t->user_id)
                <details>
                    <summary>Edit my task</summary>
                    <form class="stack mt-3" method="post" action="{{ route('tasks') }}" enctype="multipart/form-data">@csrf
                        <input type="hidden" name="id" value="{{ $t->id }}">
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
                @endif
            </div>
            @empty<p>No tasks for this date.</p>@endforelse
            @elseif($page==='reports')
            <h2>Weeks starting in {{ $date->format('F Y') }}</h2>
            @forelse($reports as $file)
            <div class="bar border-top pt-3"><span><strong>{{ $users[$file->user_id]->name }}</strong><small>Week of {{ $file->day }} · Uploaded {{ $file->created_at }}</small></span>
                <a href="{{ url('reports/'.$file->id) }}"><i class="bi bi-download"></i> {{ $file->filename }}</a>
            </div>
            @empty<p>No reports for this month.</p>@endforelse
            @else
            <h2>{{ $admin?'Team inbox':'Admin responses' }}</h2>
            @forelse($messages as $m)
            <article class="border-top pt-3" id="m{{ $m->id }}">
                <div class="bar"><strong>{{ $users[$m->user_id]->name }}</strong><span class="pill tone-{{ $m->status==='Pending'?2:($m->status==='Declined'?3:1) }}">{{ $m->status }}</span></div>
                <small>{{ $m->category }} · {{ $m->day }} · Sent {{ $m->created_at }}</small>
                <p class="copy">{{ $m->body }}</p>
                @if($m->reviewer)<div class="bg-light p-3 mb-3 rounded"><strong>{{ $users[$m->reviewer]->name ?? "Administrator" }}</strong> · {{ $m->updated_at }}
                    <div class="copy mb-0">{{ $m->reply ?: 'Request '.strtolower($m->status).'.' }}</div>
                </div>@endif
                @if($admin)
                <details>
                    <summary>Review request</summary>
                    <form method="post" action="{{ url('backend/messages/'.$m->id) }}" class="stack mt-3">@csrf
                        <select name="status" class="form-select" aria-label="Decision">@foreach(['Acknowledged','Approved','Declined'] as $s)<option @selected($m->status===$s)>{{ $s }}</option>@endforeach</select>
                        <textarea class="form-control" name="reply" aria-label="Reply" placeholder="Optional reply" maxlength="1200">{{ $m->reply }}</textarea>
                        <small>Approval leaves the attendance register unchanged.</small>
                        <button class="btn btn-primary">Save response</button>
                    </form>
                </details>
                @endif
            </article>
            @empty<p class="muted mb-0">{{ $admin?'No messages yet.':'No responses from administrators yet.' }}</p>@endforelse
            @endif
        </section>
    </div>
</div>
@endif
