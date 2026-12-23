<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreatePlatformAdmin extends Command
{
    protected $signature = 'platform-admin:create {--name=} {--email=}';

    protected $description = 'Create a Super Admin account in the separate platform identity store';

    public function handle(): int
    {
        $name = trim((string) ($this->option('name') ?: $this->ask('Super Admin name')));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Super Admin email'))));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email],
            [
                'name' => ['required', 'string', 'max:190'],
                'email' => ['required', 'email', 'max:190', 'unique:platform_admins,email'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (minimum 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        if (strlen($password) < 12 || !hash_equals($password, $confirmation)) {
            $this->error('Password must be at least 12 characters and both entries must match.');

            return self::FAILURE;
        }

        PlatformAdmin::create([
            'name' => $name,
            'email' => $email,
            'role' => 'super_admin',
            'password' => $password,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->info('Super Admin account created. Password was neither displayed nor logged.');

        return self::SUCCESS;
    }
}
