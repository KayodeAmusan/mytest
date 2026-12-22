<?php

namespace App\Console\Commands;

use App\Models\ExternalIdentity;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateAuracleOperator extends Command
{
    protected $signature = 'assessment:create-operator {email} {name} {--password=}';

    protected $description = 'Create a first-party Auracle operator account';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }
        $password = (string) ($this->option('password') ?: $this->secret('Password (minimum 12 characters)'));
        if (strlen($password) < 12) {
            $this->error('The password must contain at least 12 characters.');

            return self::FAILURE;
        }
        $existing = User::query()->where('email', $email)->first();
        if ($existing && ExternalIdentity::query()->where('user_id', $existing->id)->where('role', '!=', 'auracle_admin')->exists()) {
            $this->error('That email already belongs to a non-operator account.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $password, $existing): void {
            $user = $existing ?: new User;
            $user->fill(['name' => trim((string) $this->argument('name')), 'email' => $email, 'password' => $password]);
            $user->email_verified_at = now();
            $user->save();
            ExternalIdentity::query()->updateOrCreate(
                ['user_id' => $user->id, 'tenant_id' => null],
                ['public_id' => (string) Str::uuid(), 'opaque_id' => 'operator:'.$user->id,
                    'role' => 'auracle_admin', 'status' => 'active', 'attributes' => ['first_party' => true]],
            );
        });

        $this->info('Auracle operator created.');

        return self::SUCCESS;
    }
}
