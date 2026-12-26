@extends('backend.layout')
@section('backend_content')
<div class="bar mb-4">
    <h1>Employees</h1>
</div>
<div class="row g-4">
    <div class="col-lg-5">
        <form class="card p-4 stack" method="post" action="{{ url('backend/employees') }}">
            @csrf
            <div class="bar">
                <h2>{{ $edit?'Edit profile':'Add employee' }}</h2>@if($edit)<a href="{{ route('backend.employees') }}">New employee</a>@endif
            </div>
            <input type="hidden" name="id" value="{{ $edit?->id }}">
            @foreach(['name'=>'Full name','email'=>'Work email','department'=>'Department'] as $key=>$label)
            <label>{{ $label }}<input class="form-control" type="{{ $key==='email'?'email':'text' }}" name="{{ $key }}" value="{{ old($key,$edit?->{$key}) }}" required></label>
            @endforeach
            @if($self)
            <input type="hidden" name="admin" value="1"><input type="hidden" name="active" value="1">
            <a href="{{ route('account') }}">Change my password</a>
            @else
            <label>Access<select class="form-select" name="admin">
                    <option value="0">Employee</option>
                    <option value="1" @selected($edit?->admin)>Administrator</option>
                </select></label>
            <label>Account<select class="form-select" name="active">
                    <option value="1">Active</option>
                    <option value="0" @selected($edit && !$edit->active)>Inactive</option>
                </select></label>
            <label>{{ $edit?'Reset password (leave empty to keep)':'Initial password' }}<input type="password" name="password" class="form-control" minlength="12" maxlength="72" autocomplete="new-password" @required(!$edit)></label>
            <small>Use at least 12 characters. Share sign-in details privately. Saving signs this person out.</small>
            @endif
            <button class="btn btn-primary">Save profile</button>
        </form>
    </div>
    <div class="col-lg-7">
        <section class="card p-4 stack">
            <h2>Team directory</h2>
            <input type="search" id="search" class="form-control" placeholder="Search by name or department" aria-label="Search directory">
            @foreach($users as $u)
            <div class="bar border-top pt-3" data-row data-key="{{ $u->name }} {{ $u->department }}">
                <span>{{ $u->name }}<small>{{ $u->department }} · {{ $u->active?($u->admin?'Admin':'Employee'):'Inactive' }}</small></span>
                <a href="{{ route('attendance',['person'=>$u->id]) }}">History</a>
                <a class="btn btn-light" href="{{ route('backend.employees',['edit'=>$u->id]) }}">Edit</a>
            </div>
            @endforeach
            <small id="count">{{ $users->count() }} accounts</small>
        </section>
    </div>
</div>
@endsection
