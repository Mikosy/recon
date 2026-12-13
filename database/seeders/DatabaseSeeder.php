<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@recon.test'], [
            'name' => 'Admin', 'password' => 'mynumber', 'role' => UserRole::Admin,
        ]);
        User::updateOrCreate(['email' => 'reconciler@recon.test'], [
            'name' => 'Reconciler', 'password' => 'mynumber', 'role' => UserRole::Reconciler,
        ]);
        User::updateOrCreate(['email' => 'viewer@recon.test'], [
            'name' => 'Viewer', 'password' => 'mynumber', 'role' => UserRole::Viewer,
        ]);

    }
}