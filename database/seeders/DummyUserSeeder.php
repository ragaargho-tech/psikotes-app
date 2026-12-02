<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;

class DummyUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! App::environment(['local', 'testing'])) {
            return;
        }

        $password = config('dummy_accounts.password');

        if (empty($password)) {
            $this->command?->warn('DUMMY_PASSWORD kosong di .env; akun dummy tidak dibuat.');

            return;
        }

        foreach (config('dummy_accounts.accounts') as $role => $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'password' => Hash::make($password)],
            );

            $user->syncRoles([$role]);
        }

        $this->command?->info('Akun dummy dibuat/diperbarui. Kata sandi: '.$password);
    }
}
