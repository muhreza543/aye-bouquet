<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $owner;
    protected $florist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);
        $this->florist = User::factory()->create([
            'role' => 'florist',
            'is_active' => true,
        ]);
    }

    public function test_owner_can_toggle_florist_status()
    {
        $this->actingAs($this->owner);

        // Deactivate florist
        $response = $this->post(route('admin.users.toggle', $this->florist->id));
        $response->assertStatus(302);
        $this->assertFalse($this->florist->fresh()->is_active);

        // Reactivate florist
        $response = $this->post(route('admin.users.toggle', $this->florist->id));
        $response->assertStatus(302);
        $this->assertTrue($this->florist->fresh()->is_active);
    }

    public function test_owner_can_toggle_own_status()
    {
        $this->actingAs($this->owner);

        $response = $this->post(route('admin.users.toggle', $this->owner->id));
        $response->assertStatus(302);
        $this->assertFalse($this->owner->fresh()->is_active);

        $response = $this->post(route('admin.users.toggle', $this->owner->id));
        $response->assertStatus(302);
        $this->assertTrue($this->owner->fresh()->is_active);
    }

    public function test_deactivated_florist_cannot_login()
    {
        $this->florist->update(['is_active' => false]);

        $response = $this->post(route('login.post'), [
            'username' => $this->florist->username,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_owner_can_create_florist_with_symbols_in_username()
    {
        $this->actingAs($this->owner);

        $response = $this->post(route('admin.users.store'), [
            'name' => 'Florist Sukoharjo',
            'username' => 'florist.aye_1',
            'email' => 'florist.aye@example.com',
            'password' => 'secret123',
            'role' => 'florist',
            'phone' => '089605921432',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'username' => 'florist.aye_1',
            'role' => 'florist',
            'is_active' => true,
        ]);
    }
}
