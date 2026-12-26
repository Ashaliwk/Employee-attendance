<?php

use App\Models\User;
use Illuminate\Support\Facades\{Artisan,Validator};

Artisan::command('gmet:admin {--if-missing}', function () {
    if (User::where('admin',true)->exists()) {
        if ($this->option('if-missing')) return 0;
        $this->error('An admin already exists. Use Staff access in the admin panel.');
        return 1;
    }
    $data = ['name'=>$this->ask('Full name'), 'email'=>strtolower(trim((string)$this->ask('Email'))),
        'password'=>$this->secret('Password (12 or more characters)'),
        'password_confirmation'=>$this->secret('Confirm password')];
    $check = Validator::make($data, ['name'=>'required|string|max:80','email'=>'required|email|max:200|unique:users',
        'password'=>'required|string|min:12|max:72|confirmed']);
    if ($check->fails()) {
        $this->error($check->errors()->first());
        return 1;
    }
    User::forceCreate($check->validated()+['admin'=>true]);
    $this->info('Administrator created. Sign in with your email and password.');
})->purpose('Create the first GMET administrator');
