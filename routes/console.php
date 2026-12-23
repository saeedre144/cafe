<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('store:admin', function () {
    $email = $this->ask('Admin email');
    $password = $this->secret('Password (minimum 12 characters)');
    $confirm = $this->secret('Repeat password');
    $v = Validator::make(compact('email', 'password', 'confirm'), ['email' => 'required|email|unique:users', 'password' => 'required|string|min:12', 'confirm' => 'required|same:password']);
    if ($v->fails()) {
        $this->error($v->errors()->first());

        return 1;
    }
    $user = new User(['name' => 'Taaq', 'email' => $email, 'password' => $password]);
    $user->admin = true;
    $user->save();
    $this->info('Administrator created.');
})->purpose('Create a store administrator');
