@extends('backend.layout')
@section('backend_content')
@php
$initials=fn($name)=>mb_strtoupper(collect(explode(' ',trim($name)))->take(2)->map(fn($n)=>mb_substr($n,0,1))->join(''));
$statusTones=['Present'=>1,'Late'=>2,'Absent'=>3,'Unmarked'=>4];
@endphp
<div class="bar mb-4 no-print">
    <h1>Attendance report</h1>
</div>
<section class="card p-4 mb-4 no-print">
    <form method="get" action="{{ route('backend.report') }}" class="d-flex flex-wrap align-items-end gap-3">
        <label>From date<input type="date" name="from" class="form-control" value="{{ $from }}" required></label>
        <label>To date<input type="date" name="to" class="form-control" value="{{ $to }}" required></label>
        <label>Department
            <select name="department" class="form-select">
                <option value="">All departments</option>
                @foreach($departments as $dept)
                <option value="{{ $dept }}" @selected($department===$dept)>{{ $dept }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-primary"><i class="bi bi-funnel"></i> Generate report</button>
        <div class="ms-auto d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-secondary bg-white" onclick="window.print()"><i class="bi bi-printer"></i> Print / PDF</button>
            <a class="btn btn-outline-secondary bg-white" href="{{ route('backend.report.export',['from'=>$from,'to'=>$to,'department'=>$department]) }}"><i class="bi bi-download"></i> Download CSV</a>
        </div>
    </form>
</section>

<section class="card p-4 mb-4">
    <div class="bar">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('images/gmet-logo.jpg') }}" alt="GMET logo" class="report-logo">
            <div>
                <h2>GMET All-Employees Attendance Report</h2>
                <small>{{ \Carbon\Carbon::parse($from)->format('M j, Y') }} – {{ \Carbon\Carbon::parse($to)->format('M j, Y') }}@if($department) · {{ $department }}@endif</small>
            </div>
        </div>
        <small>Generated {{ now()->format('M j, Y g:i A') }} PKT</small>
    </div>
</section>

<div class="row row-cols-2 row-cols-xl-4 g-3 mb-4">
    @foreach([
        ['Employees',$totals['staff'],'people'],
        ['Present',$totals['present'],'person-check'],
        ['Late',$totals['late'],'clock'],
        ['Absent',$totals['absent'],'person-x'],
    ] as [$label,$value,$icon])
    <div class="col">
        <div class="card metric tone-{{ $loop->index }}">
            <span><i class="bi bi-{{ $icon }}"></i>{{ $label }}</span>
            <b>{{ $value }}</b>
        </div>
    </div>
    @endforeach
</div>

<section class="card overflow-hidden mb-4">
    <div class="bar p-3 p-sm-4">
        <h2>Employee attendance summary</h2>
        <small>{{ $summary->count() }} staff · {{ $totals['marked'] }} attendance marks{{ $totals['rate']!==null ? ' · '.$totals['rate'].'% attended' : '' }}</small>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 register">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Present</th>
                    <th>Late</th>
                    <th>Absent</th>
                    <th>Marked</th>
                    <th>Attendance %</th>
                    <th>Tasks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($summary as $row)
                <tr>
                    <td>
                        <a class="profile" href="{{ route('attendance',['person'=>$row->id,'day'=>$to]) }}">
                            <span class="avatar tone-{{ $loop->index%4 }}">{{ $initials($row->name) }}</span>
                            <span>{{ $row->name }}@if(!$row->active)<small>Inactive</small>@endif</span>
                        </a>
                    </td>
                    <td data-label="Department">{{ $row->department }}</td>
                    <td data-label="Present"><span class="pill tone-1">{{ $row->present }}</span></td>
                    <td data-label="Late"><span class="pill tone-2">{{ $row->late }}</span></td>
                    <td data-label="Absent"><span class="pill tone-3">{{ $row->absent }}</span></td>
                    <td data-label="Marked">{{ $row->marked }}</td>
                    <td data-label="Attendance %"><strong>{{ $row->rate !== null ? $row->rate.'%' : '—' }}</strong></td>
                    <td data-label="Tasks">{{ $row->tasks_completed }} / {{ $row->tasks_total }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="p-4 text-center muted">No employees match the selected filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="card overflow-hidden">
    <div class="bar p-3 p-sm-4">
        <h2>Detailed daily log</h2>
        <small>{{ $records->count() }} recorded entries</small>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 register">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                @php $emp = $allUsers[$rec->user_id]; @endphp
                <tr>
                    <td data-label="Date"><a href="{{ route('attendance',['day'=>$rec->day,'person'=>$emp->id]) }}">{{ $rec->day }}</a></td>
                    <td data-label="Employee">{{ $emp->name }}</td>
                    <td data-label="Department">{{ $emp->department }}</td>
                    <td data-label="Status"><span class="pill tone-{{ $statusTones[$rec->status]??4 }}">{{ $rec->status }}</span></td>
                </tr>
                @empty
                <tr><td colspan="4" class="p-4 text-center muted">No attendance records found in this date range.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
