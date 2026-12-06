<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('recruitment:create-admin')]
#[Description('Create a super administrator account for the recruitment portal')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Full name'),
            'email' => $this->ask('Email address'),
            'password' => $this->secret('Password (min. 10 characters, upper and lower case, a number)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users'],
            'password' => ['required', Password::min(10)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([...$data, 'role' => UserRole::SuperAdmin, 'is_active' => true]);

        $this->info("Super administrator {$data['email']} created.");

        return self::SUCCESS;
    }
}
