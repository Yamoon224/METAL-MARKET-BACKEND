<?php

namespace Tests\Unit\Staff;

use App\Models\User;
use App\Modules\Staff\Services\StaffService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StaffServiceTest extends TestCase
{
    use RefreshDatabase;

    private StaffService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->service = new StaffService;
    }

    private function user(string $role, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);
        $user->assignRole($role);

        return $user;
    }

    public function test_create_assigns_role_and_hashes_password(): void
    {
        $user = $this->service->create([
            'name' => 'A', 'email' => 'a@x.ci', 'password' => 'secret1234', 'role' => 'manager',
        ]);

        $this->assertTrue($user->hasRole('manager'));
        $this->assertNotSame('secret1234', $user->password);
        $this->assertTrue($user->is_active);
    }

    public function test_cannot_demote_last_active_admin(): void
    {
        $actor = $this->user('manager');
        $admin = $this->user('admin');

        $this->expectException(ValidationException::class);

        $this->service->update($actor, $admin, ['role' => 'manager']);
    }

    public function test_can_demote_admin_when_another_active_admin_exists(): void
    {
        $actor = $this->user('admin');
        $other = $this->user('admin');

        $updated = $this->service->update($actor, $other, ['role' => 'manager']);

        $this->assertTrue($updated->hasRole('manager'));
        $this->assertFalse($updated->hasRole('admin'));
    }

    public function test_cannot_delete_self(): void
    {
        $admin = $this->user('admin');
        $this->user('admin');

        $this->expectException(ValidationException::class);

        $this->service->delete($admin, $admin);
    }

    public function test_cannot_delete_last_active_admin(): void
    {
        $actor = $this->user('manager');
        $admin = $this->user('admin');

        $this->expectException(ValidationException::class);

        $this->service->delete($actor, $admin);
    }

    public function test_deactivation_revokes_tokens(): void
    {
        $actor = $this->user('admin');
        $manager = $this->user('manager');
        $manager->createToken('api');

        $this->service->update($actor, $manager, ['is_active' => false]);

        $this->assertSame(0, $manager->tokens()->count());
    }
}
