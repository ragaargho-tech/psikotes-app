<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Peran sistem. Dibuat berulang aman (firstOrCreate).
     */
    public const ROLES = ['admin', 'operator', 'skorer', 'asesor', 'kepala_lab'];

    public function run(): void
    {
        foreach (self::ROLES as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }
}
