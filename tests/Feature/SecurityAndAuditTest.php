<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed database so test environment has categories, tags, etc.
        $this->seed();
    }

    public function test_public_pages_load_cleanly(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $responseAi = $this->get('/rekomendasi-ai');
        $responseAi->assertStatus(200);
    }

    public function test_login_page_renders_with_security_headers(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Portal Pengelola AYE Bouquet');
        $response->assertSee('Masuk ke Sistem');
        $response->assertDontSee('Ingat saya di perangkat ini');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-XSS-Protection', '1; mode=block');
    }

    public function test_passwords_are_bcrypt_hashed_in_database(): void
    {
        $users = User::all();
        $this->assertNotEmpty($users);

        foreach ($users as $user) {
            $this->assertTrue(str_starts_with($user->password, '$2y$'), "User {$user->username} password is not Bcrypt hashed");
            $this->assertEquals(60, strlen($user->password), "User {$user->username} hash length is invalid");
        }
    }

    public function test_owner_can_access_confidential_finance_and_users(): void
    {
        $owner = User::where('role', 'owner')->first();
        if (!$owner) {
            $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        }

        $this->actingAs($owner);

        $responseDashboard = $this->get('/admin/dashboard');
        $responseDashboard->assertStatus(200);

        $responseFinance = $this->get('/admin/keuangan');
        $responseFinance->assertStatus(200);

        $responseUsers = $this->get('/admin/pengguna');
        $responseUsers->assertStatus(200);
    }

    public function test_karyawan_cannot_access_owner_exclusive_menus(): void
    {
        $karyawan = User::where('role', 'karyawan')->first();
        if (!$karyawan) {
            $karyawan = User::factory()->create(['role' => 'karyawan', 'is_active' => true]);
        }

        $this->actingAs($karyawan);

        // Karyawan can access operational dashboard
        $responseDashboard = $this->get('/admin/dashboard');
        $responseDashboard->assertStatus(200);

        // Karyawan must NOT access finance or user management (redirects or 403)
        $responseFinance = $this->get('/admin/keuangan');
        $this->assertContains($responseFinance->status(), [302, 403]);

        $responseUsers = $this->get('/admin/pengguna');
        $this->assertContains($responseUsers->status(), [302, 403]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactive = User::factory()->create([
            'username' => 'inactive_tester',
            'is_active' => false,
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'username' => 'inactive_tester',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('username');
    }

    public function test_owner_can_manage_announcements_and_toggle_holiday(): void
    {
        $owner = User::where('role', 'owner')->first();
        if (!$owner) {
            $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        }

        $this->actingAs($owner);

        // 1. Owner can view announcement page
        $response = $this->get('/admin/pengumuman');
        $response->assertStatus(200);

        // 2. Owner creates a store holiday announcement
        $postResponse = $this->post('/admin/pengumuman', [
            'title' => 'Toko Libur Hari Ini',
            'content' => 'Toko fisik libur sementara untuk istirahat tim florist.',
            'type' => 'libur',
            'is_active' => '1',
        ]);
        $postResponse->assertRedirect('/admin/pengumuman');

        $this->assertDatabaseHas('announcements', [
            'title' => 'Toko Libur Hari Ini',
            'type' => 'libur',
            'is_active' => true,
        ]);

        // 3. Public landing page now reflects holiday status
        $publicResponse = $this->get('/');
        $publicResponse->assertStatus(200);
        $publicResponse->assertSee('Toko Sedang Libur');

        // 4. Toggle active to OFF
        $announcement = \App\Models\Announcement::where('title', 'Toko Libur Hari Ini')->first();
        $this->assertNotNull($announcement);

        $toggleResponse = $this->post("/admin/pengumuman/{$announcement->id}/toggle");
        $toggleResponse->assertRedirect('/admin/pengumuman');

        $announcement->refresh();
        $this->assertFalse($announcement->is_active);

        // 5. Landing page now returns to normal status
        $normalResponse = $this->get('/');
        $normalResponse->assertStatus(200);
        $normalResponse->assertSee('Siap Menerima Pesanan');
    }

    public function test_owner_can_manage_custom_banks_and_see_in_finance(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner);

        // 1. Finance page renders with default banks (Bank BCA & SeaBank)
        $financeResponse = $this->get('/admin/keuangan');
        $financeResponse->assertStatus(200);
        $financeResponse->assertSee('Bank BCA');
        $financeResponse->assertSee('SeaBank');

        // 2. Owner adds a new custom bank
        $postResponse = $this->post('/admin/keuangan/bank', [
            'name' => 'Bank Mandiri',
            'account_number' => '1234567890',
            'account_holder' => 'AYE Bouquet Store',
        ]);
        $postResponse->assertRedirect();
        $this->assertDatabaseHas('banks', [
            'name' => 'Bank Mandiri',
            'account_number' => '1234567890',
        ]);

        // 3. New bank appears in finance page
        $updatedFinance = $this->get('/admin/keuangan');
        $updatedFinance->assertSee('Bank Mandiri');

        // 4. Owner can delete custom bank
        $customBank = \App\Models\Bank::where('name', 'Bank Mandiri')->first();
        $this->assertNotNull($customBank);
        $deleteResponse = $this->delete("/admin/keuangan/bank/{$customBank->id}");
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('banks', [
            'id' => $customBank->id,
        ]);
    }

    public function test_automatic_store_hours_transition_at_20_00_wib(): void
    {
        // 1. Pastikan tidak ada pengumuman libur yang aktif
        \App\Models\Announcement::where('type', 'libur')->update(['is_active' => false]);

        // 2. Simulasi Pukul 19:59 WIB (Toko Masih Buka)
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-11-28 19:59:00', 'Asia/Jakarta'));
        $openResponse = $this->get('/');
        $openResponse->assertStatus(200);
        $openResponse->assertSee('Buka Sekarang');

        // 3. Simulasi Tepat Pukul 20:00:00 WIB (Toko Otomatis Tutup Sementara)
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-11-28 20:00:00', 'Asia/Jakarta'));
        $closedResponse = $this->get('/');
        $closedResponse->assertStatus(200);
        $closedResponse->assertSee('Tutup Sementara');
        $closedResponse->assertSee('Buka Pukul 08:00 WIB');

        // 4. Simulasi Pukul 07:59:59 WIB Besok Pagi (Masih Tutup)
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-11-29 07:59:59', 'Asia/Jakarta'));
        $morningClosed = $this->get('/');
        $morningClosed->assertSee('Tutup Sementara');

        // 5. Simulasi Tepat Pukul 08:00:00 WIB Besok Pagi (Otomatis Buka Kembali)
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-11-29 08:00:00', 'Asia/Jakarta'));
        $morningOpen = $this->get('/');
        $morningOpen->assertSee('Buka Sekarang');

        // Reset jam simulasi
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_owner_can_reveal_staff_password_with_security_pin(): void
    {
        $owner = User::where('role', 'owner')->first();
        if (!$owner) {
            $owner = User::factory()->create([
                'role' => 'owner',
                'security_pin' => Hash::make('123456'),
            ]);
        } else {
            $owner->security_pin = Hash::make('123456');
            $owner->save();
        }

        $staff = User::where('role', 'karyawan')->first();
        if (!$staff) {
            $staff = User::factory()->create([
                'name' => 'Reza Staff',
                'username' => 'reza_test',
                'role' => 'karyawan',
                'encrypted_password' => \Illuminate\Support\Facades\Crypt::encryptString('staf_secret_999'),
            ]);
        } else {
            $staff->encrypted_password = \Illuminate\Support\Facades\Crypt::encryptString('staf_secret_999');
            $staff->save();
        }

        // 1. Owner provides correct PIN (123456)
        $this->actingAs($owner);
        $response = $this->postJson("/admin/pengguna/{$staff->id}/lihat-sandi", [
            'pin' => '123456',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'password' => 'staf_secret_999',
        ]);

        // 2. Owner provides wrong PIN
        $wrongResponse = $this->postJson("/admin/pengguna/{$staff->id}/lihat-sandi", [
            'pin' => '999999',
        ]);
        $wrongResponse->assertStatus(422);
        $wrongResponse->assertJson([
            'success' => false,
        ]);

        // 3. Karyawan tries to reveal password (Forbidden 403)
        $this->actingAs($staff);
        $forbiddenResponse = $this->postJson("/admin/pengguna/{$staff->id}/lihat-sandi", [
            'pin' => '123456',
        ]);
        $forbiddenResponse->assertStatus(403);
    }

    public function test_owner_can_update_security_pin(): void
    {
        $owner = User::where('role', 'owner')->first();
        $owner->security_pin = Hash::make('123456');
        $owner->save();

        $this->actingAs($owner);
        $response = $this->post('/admin/pengguna/update-pin', [
            'current_pin' => '123456',
            'new_pin' => '654321',
            'new_pin_confirmation' => '654321',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $owner->refresh();
        $this->assertTrue(Hash::check('654321', $owner->security_pin));

        // Test via AJAX / JSON
        $jsonResponse = $this->postJson('/admin/pengguna/update-pin', [
            'current_pin' => '654321',
            'new_pin' => '888999',
            'new_pin_confirmation' => '888999',
        ]);

        $jsonResponse->assertStatus(200);
        $jsonResponse->assertJson(['success' => true]);

        // Wrong current pin via AJAX
        $wrongResponse = $this->postJson('/admin/pengguna/update-pin', [
            'current_pin' => '000000',
            'new_pin' => '111222',
            'new_pin_confirmation' => '111222',
        ]);
        $wrongResponse->assertStatus(422);
        $wrongResponse->assertJson(['success' => false]);
    }
}
