<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@recon.test'], [
            'name' => 'Admin', 'password' => 'password', 'role' => UserRole::Admin,
        ]);
        User::updateOrCreate(['email' => 'reconciler@recon.test'], [
            'name' => 'Reconciler', 'password' => 'password', 'role' => UserRole::Reconciler,
        ]);
        User::updateOrCreate(['email' => 'viewer@recon.test'], [
            'name' => 'Viewer', 'password' => 'password', 'role' => UserRole::Viewer,
        ]);
        User::updateOrCreate(['email' => 'engine@recon.test'], [
            'name' => 'Settlement Engine', 'password' => 'password', 'role' => UserRole::Engine,
        ]);
    }
}