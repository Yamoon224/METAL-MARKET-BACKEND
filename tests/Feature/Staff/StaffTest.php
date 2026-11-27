<?php

namespace Tests\Feature\Staff;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Awa Koné',
            'email' => 'awa@metalmarket.ci',
            'password' => 'secret1234',
            'role' => 'manager',
        ], $overrides);
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/admin/staff')->assertUnauthorized();
    }

    public function test_manager_gets_403(): void
    {
        $this->seedRoles();
        $manager = User::factory()->create();
        $manager->assignRole('manager');
        $this->actingAs($manager, 'sanctum');

        $this->getJson('/api/admin/staff')->assertForbidden();
        $this->postJson('/api/admin/staff', $this->payload())->assertForbidden();
    }

    public function test_admin_can_list_staff(): void
    {
        $admin = $this->actingAsAdmin();

        $this->getJson('/api/admin/staff')
            ->assertOk()
            ->assertJsonPath('data.0.id', $admin->id)
            ->assertJsonPath('data.0.roles.0', 'admin');
    }

    public function test_admin_can_create_staff(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/staff', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.email', 'awa@metalmarket.ci')
            ->assertJsonPath('data.roles.0', 'manager')
            ->assertJsonPath('data.is_active', true);

        $this->assertTrue(User::where('email', 'awa@metalmarket.ci')->first()->hasRole('manager'));
    }

    public function test_create_validates_payload(): void
    {
        $admin = $this->actingAsAdmin();

        $this->postJson('/api/admin/staff', $this->payload(['email' => $admin->email, 'password' => 'short', 'role' => 'root']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password', 'role']);
    }

    public function test_admin_can_update_role_and_password(): void
    {
        $this->actingAsAdmin();
        $staff = User::factory()->create();
        $staff->assignRole('manager');
        $oldHash = $staff->password;

        $this->putJson("/api/admin/staff/{$staff->id}", ['role' => 'admin', 'password' => 'newpassword1'])
            ->assertOk()
            ->assertJsonPath('data.roles.0', 'admin');

        $this->assertNotSame($oldHash, $staff->fresh()->password);
    }

    public function test_update_without_password_keeps_it(): void
    {
        $this->actingAsAdmin();
        $staff = User::factory()->create();
        $staff->assignRole('manager');
        $oldHash = $staff->password;

        $this->putJson("/api/admin/staff/{$staff->id}", ['name' => 'Nouveau', 'password' => null])->assertOk();

        $this->assertSame($oldHash, $staff->fresh()->password);
        $this->assertSame('Nouveau', $staff->fresh()->name);
    }

    public function test_admin_can_delete_staff(): void
    {
        $this->actingAsAdmin();
        $staff = User::factory()->create();
        $staff->assignRole('manager');

        $this->deleteJson("/api/admin/staff/{$staff->id}")->assertNoContent();

        $this->assertModelMissing($staff);
    }

    public function test_admin_cannot_delete_deactivate_or_demote_themselves(): void
    {
        $admin = $this->actingAsAdmin();
        $other = User::factory()->create();
        $other->assignRole('admin');

        $this->deleteJson("/api/admin/staff/{$admin->id}")->assertUnprocessable();
        $this->putJson("/api/admin/staff/{$admin->id}", ['is_active' => false])->assertUnprocessable();
        $this->putJson("/api/admin/staff/{$admin->id}", ['role' => 'manager'])->assertUnprocessable();
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_last_active_admin_is_protected(): void
    {
        $actor = $this->actingAsAdmin();
        $actor->update(['is_active' => false]);
        $solo = User::factory()->create();
        $solo->assignRole('admin');

        $this->putJson("/api/admin/staff/{$solo->id}", ['role' => 'manager'])->assertUnprocessable();
        $this->putJson("/api/admin/staff/{$solo->id}", ['is_active' => false])->assertUnprocessable();
        $this->deleteJson("/api/admin/staff/{$solo->id}")->assertUnprocessable();
        $this->assertTrue($solo->fresh()->hasRole('admin'));
    }

    public function test_deactivating_revokes_tokens(): void
    {
        $this->actingAsAdmin();
        $staff = User::factory()->create();
        $staff->assignRole('manager');
        $staff->createToken('api');

        $this->putJson("/api/admin/staff/{$staff->id}", ['is_active' => false])->assertOk();

        $this->assertSame(0, $staff->tokens()->count());
        $this->assertFalse($staff->fresh()->is_active);
    }

    public function test_password_reset_revokes_existing_tokens(): void
    {
        $this->actingAsAdmin();
        $staff = User::factory()->create();
        $staff->assignRole('manager');
        $staff->createToken('api');

        $this->putJson("/api/admin/staff/{$staff->id}", ['password' => 'new-secret-123'])->assertOk();

        $this->assertSame(0, $staff->tokens()->count());
    }

    public function test_email_change_and_role_change_revoke_existing_tokens(): void
    {
        $this->actingAsAdmin();
        $staff = User::factory()->create();
        $staff->assignRole('admin');
        $staff->createToken('api');

        $this->putJson("/api/admin/staff/{$staff->id}", ['email' => 'nouveau@metalmarket.ci'])->assertOk();
        $this->assertSame(0, $staff->tokens()->count());

        $staff->createToken('api');
        $this->putJson("/api/admin/staff/{$staff->id}", ['role' => 'manager'])->assertOk();
        $this->assertSame(0, $staff->tokens()->count());
    }

    public function test_harmless_update_keeps_tokens(): void
    {
        $this->actingAsAdmin();
        $staff = User::factory()->create();
        $staff->assignRole('manager');
        $staff->createToken('api');

        $this->putJson("/api/admin/staff/{$staff->id}", ['name' => 'Nouveau nom'])->assertOk();

        $this->assertSame(1, $staff->tokens()->count());
    }
}
