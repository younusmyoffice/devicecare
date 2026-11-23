<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Full name}
        {--email= : Login email}
        {--phone= : 10-digit mobile number}
        {--password= : Password (minimum 8 characters)}';

    protected $description = 'Create the first real super-admin account for a production install';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Full name');
        $email = $this->option('email') ?: $this->ask('Email address');
        $phone = $this->option('phone') ?: $this->ask('Mobile number (10 digits)');
        $password = $this->option('password') ?: $this->secret('Password (minimum 8 characters)');

        $input = validator(
            compact('name', 'email', 'phone', 'password'),
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:191', 'unique:users,email'],
                'phone' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users,phone'],
                'password' => ['required', 'string', 'min:8'],
            ],
        )->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password' => Hash::make($input['password']),
            'type' => 'staff',
            'is_active' => true,
            'phone_verified_at' => now(),
            'email_verified_at' => now(),
            'referral_code' => strtoupper(Str::random(8)),
        ]);

        Role::findOrCreate('super_admin', 'web');
        $user->assignRole('super_admin');

        $this->info("Super admin created: {$user->email} (#{$user->id})");

        return self::SUCCESS;
    }
}
