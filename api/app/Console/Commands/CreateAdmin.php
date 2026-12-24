<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {--email=} {--password=}';

    protected $description = 'Create an admin account, or reset the password of an existing one';

    public function handle(): int
    {
        $input = [
            'email' => $this->option('email') ?? $this->ask('Email'),
            'password' => $this->option('password') ?? $this->secret('Mật khẩu (tối thiểu 10 ký tự)'),
        ];
        $validator = Validator::make($input, ['email' => 'required|email', 'password' => 'required|min:10']);
        if ($validator->fails()) {
            collect($validator->errors()->all())->each(fn ($message) => $this->error($message));

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $input['email']]);
        $user->forceFill([
            'name' => $user->name ?? 'Admin',
            'password' => $input['password'],
            'is_admin' => true,
        ])->save();
        $this->info("Admin {$user->email} đã sẵn sàng.");

        return self::SUCCESS;
    }
}
