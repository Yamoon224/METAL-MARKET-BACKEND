<?php

namespace Tests\Concerns;

use App\Models\User;
use Database\Seeders\RoleSeeder;

trait SeedsRoles
{
    protected function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    protected function actingAsAdmin(): User
    {
        $this->seedRoles();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin, 'sanctum');

        return $admin;
    }
}
