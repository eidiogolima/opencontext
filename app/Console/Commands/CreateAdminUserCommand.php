<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Users\CreateUserAction;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('users:create-admin
    {email : The e-mail of the admin}
    {--name= : The display name; defaults to the e-mail prefix}
    {--password= : The password; required when the user does not exist yet}
    {--reset-password : Also replace the password of an existing user with --password}')]
#[Description('Create an admin user, or promote the existing user with that e-mail')]
class CreateAdminUserCommand extends Command
{
    public function handle(CreateUserAction $createUser): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $attributes = ['role' => UserRole::Admin, 'email_verified_at' => $user->email_verified_at ?? now()];

            if ($this->option('reset-password')) {
                $newPassword = (string) $this->option('password');

                if ($newPassword === '') {
                    $this->error('A --password is required with --reset-password.');

                    return self::INVALID;
                }

                $attributes['password'] = $newPassword;
            }

            $user->forceFill($attributes)->save();
            $this->info("User {$email} is now an admin.");

            return self::SUCCESS;
        }

        $password = (string) $this->option('password');

        if ($password === '') {
            $this->error('A --password is required to create a new user.');

            return self::INVALID;
        }

        $name = (string) ($this->option('name') ?: strstr($email, '@', true));

        $user = $createUser->handle($name, $email, $password, UserRole::Admin);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->info("Admin {$email} created.");

        return self::SUCCESS;
    }
}
