<?php

namespace App\Modules\Access\Console;

use App\Models\User;
use App\Modules\Access\Database\Seeders\RoleSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin')]
#[Description('Create an admin account')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $this->callSilently('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        $input = [
            'name' => text('Name', required: true),
            'email' => strtolower(text('Email', required: true)),
            'password' => password('Password', required: true),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', Password::default()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User($input);
        $user->email_verified_at = now();
        $user->save();
        $user->assignRole(User::ADMIN_ROLE);

        $this->info("Admin {$user->email} created.");

        return self::SUCCESS;
    }
}
