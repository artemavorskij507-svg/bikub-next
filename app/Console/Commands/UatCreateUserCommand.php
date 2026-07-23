<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UatCreateUserCommand extends Command
{
    protected $signature = 'uat:create-user
        {--email= : Exact disposable fixture email}
        {--password= : Optional known password for controlled browser UAT}
        {--execute : Create the fixture; omitted means dry run}
        {--confirm-production : Required with --execute in production}';

    protected $description = 'Safely create one explicitly marked disposable UAT user.';

    public function handle(): int
    {
        $email = $this->option('email');
        if (! is_string($email) || trim($email) === '' || str_contains($email, '%') || str_contains($email, '_') || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email must be a non-empty exact valid email without wildcard characters.');
            return self::FAILURE;
        }
        if (! str_ends_with(strtolower($email), '@example.invalid')) {
            $this->error('Fixture email must use the .example.invalid domain.');
            return self::FAILURE;
        }
        if (User::query()->where('email', $email)->exists()) {
            $this->error('Refusing duplicate fixture email.');
            return self::FAILURE;
        }
        if (! $this->option('execute')) {
            $this->info('Dry run: no user was created.');
            Log::info('uat_create_user', ['event' => 'dry_run', 'email' => $email]);
            return self::SUCCESS;
        }
        if (app()->environment('production') && ! $this->option('confirm-production')) {
            $this->error('Refusing production execution without --confirm-production.');
            return self::FAILURE;
        }
        $password = is_string($this->option('password')) && trim($this->option('password')) !== ''
            ? $this->option('password')
            : Str::password(48);
        $user = DB::transaction(function () use ($email, $password) {
            if (User::query()->where('email', $email)->lockForUpdate()->exists()) {
                throw new \RuntimeException('Fixture email was created concurrently.');
            }
            $user = User::query()->create([
                'name' => 'Controlled UAT Fixture',
                'email' => $email,
                'password' => Hash::make($password),
                'locale' => 'en',
            ]);
            $user->forceFill(['is_test_fixture' => true, 'email_verified_at' => now()])->save();
            return $user;
        });
        if ((int) $user->id === 2 || $user->hasAnyRole(['super_admin', 'admin', 'owner', 'dispatcher', 'finance', 'support'])) {
            throw new \LogicException('Fixture invariant failed.');
        }
        Log::info('uat_create_user', ['event' => 'executed', 'user_id' => $user->id, 'email' => $email]);
        $this->info("Created fixture user ID {$user->id} {$user->email}.");
        return self::SUCCESS;
    }
}
