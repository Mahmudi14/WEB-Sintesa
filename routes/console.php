<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('sintesa:create-admin', function () {

    $name = $this->ask('Nama administrator');

    $email = strtolower(trim(
        (string) $this->ask('Alamat email')
    ));

    $password = $this->secret('Kata sandi');

    $confirmation = $this->secret('Konfirmasi kata sandi');

    $validator = Validator::make([
        'name' => $name,
        'email' => $email,
        'password' => $password,
        'password_confirmation' => $confirmation,
    ], [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
    ]);

    if ($validator->fails()) {

        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = new User();

    $user->forceFill([
        'name' => $name,
        'email' => $email,
        'password' => Hash::make($password),
        'is_admin' => true,
    ])->save();

    $this->info('Administrator berhasil dibuat.');
    $this->info('Email: ' . $email);

    return 0;
})->purpose('Membuat akun administrator SINTESA');
