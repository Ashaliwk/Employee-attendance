<section class="card overflow-hidden">
    <div class="bar p-3 p-sm-4">
        <h2>{{ $admin?'Employee attendance':'My attendance' }}</h2>
        @if($admin)
        <div class="d-flex flex-wrap gap-2"><input type="search" class="form-control compact" id="search" placeholder="Search employees" aria-label="Find employee">
            <select class="form-select w-auto" id="filter" aria-label="Status filter">
                <option value="">All statuses</option>@foreach($statuses as $s)<option>{{ $s }}</option>@endforeach
            </select>
        </div>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 register">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Status</th>@if($admin)<th>Action</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach($roster as $u)
                @php
                $m=$marks->get($u->id);
                $status=$m->status??'Unmarked';
                @endphp
                <tr data-row data-status="{{ $status }}" data-key="{{ $u->name }} {{ $u->department }}">
                    <td><a class="profile" href="{{ route('attendance',['day'=>$day,'person'=>$u->id]) }}"><span class="avatar tone-{{ $loop->index%4 }}">{{ $initials($u->name) }}</span>{{ $u->name }}</a></td>
                    <td data-label="Department">{{ $u->department }}</td>
                    <td data-label="Status"><span class="pill tone-{{ $statusTones[$status]??4 }}">{{ $status }}</span></td>
                    @if($admin)
                    <td><button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#mark" data-person="{{ $u->id }}" data-name="{{ $u->name }}" data-status="{{ $status }}" aria-label="Edit {{ $u->name }}"><i class="bi bi-pencil"></i> {{ $status==='Unmarked'?'Mark':'Edit' }}</button></td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="p-3 mb-0 muted" id="count">{{ $roster->count() }} staff · {{ $date->format('M j, Y') }}</p>
</section>
@if($admin)
<div class="modal fade" id="mark" tabindex="-1" aria-labelledby="marktitle">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content p-4 stack" method="post" action="{{ url('backend/attendance') }}">
            @csrf
            <div class="bar">
                <h2 id="marktitle">Mark attendance</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <strong id="who"></strong>
            <input type="hidden" name="user_id"><input type="hidden" name="day" value="{{ $day }}">
            <label>Status · {{ $day }}<select name="status" class="form-select">@foreach($statuses as $s)<option>{{ $s }}</option>@endforeach</select></label>
            <button class="btn btn-primary">Save attendance</button>
        </form>
    </div>
</div>
@endif
