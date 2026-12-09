<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateUserCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'user:create';

    /**
     * The console command description.
     */
    protected $description = 'Create a new user account interactively without hardcoded credentials';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = trim((string) $this->ask('Full Name'));
        if ($name === '') {
            $this->error('Full Name is required.');

            return self::FAILURE;
        }

        $username = trim((string) $this->ask('Username'));
        if ($username === '') {
            $this->error('Username is required.');

            return self::FAILURE;
        }

        if (User::where('username', $username)->exists()) {
            $this->error("Username '{$username}' is already taken.");

            return self::FAILURE;
        }

        $role = strtolower(trim((string) $this->choice('Role', ['admin', 'viewer'], 'viewer')));
        if (!in_array($role, ['admin', 'viewer'], true)) {
            $this->error("Invalid role. Must be 'admin' or 'viewer'.");

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (min. 8 characters)');
        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $confirmPassword = (string) $this->secret('Confirm Password');
        if ($password !== $confirmPassword) {
            $this->error('Password confirmation does not match.');

            return self::FAILURE;
        }

        $localPart = strtolower((string) preg_replace('/[^a-zA-Z0-9._-]/', '', $username)) ?: 'user';
        $email = $localPart . '@p611.local';
        $counter = 1;
        while (User::where('email', $email)->exists()) {
            $email = $localPart . $counter . '@p611.local';
            $counter++;
        }

        $user = User::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'role' => $role,
            'password' => Hash::make($password),
        ]);

        $this->info("User '{$user->username}' ({$user->role}) created successfully.");

        return self::SUCCESS;
    }
}
