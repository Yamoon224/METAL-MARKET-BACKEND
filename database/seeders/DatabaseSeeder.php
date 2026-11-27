<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([RoleSeeder::class, SiteSettingSeeder::class, CatalogSeeder::class]);

        $admin = User::factory()->create([
            'name' => 'Administrateur',
            'email' => 'admin@metalmarket.ci',
        ]);
        $admin->assignRole('admin');
    }
}
