<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_load_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response = $this->get('/promo');
        $response->assertStatus(200);

        $response = $this->get('/rekomendasi-ai');
        $response->assertStatus(200);

        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_admin_dashboard_and_modules_load_cleanly(): void
    {
        $owner = User::where('role', 'owner')->first();

        $routes = [
            '/admin/dashboard',
            '/admin/pesanan',
            '/admin/stok-bahan',
            '/admin/produk',
            '/admin/produk/create',
            '/admin/kategori',
            '/admin/diskon-promo',
            '/admin/keuangan',
            '/admin/pengguna',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($owner)->get($route);
            $response->assertStatus(200);
        }
    }

    public function test_karyawan_cannot_access_finance_and_user_management(): void
    {
        $karyawan = User::whereIn('role', ['florist', 'karyawan'])->first();

        // Karyawan can access operational modules
        $this->actingAs($karyawan)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($karyawan)->get('/admin/pesanan')->assertStatus(200);
        $this->actingAs($karyawan)->get('/admin/stok-bahan')->assertStatus(200);
        $this->actingAs($karyawan)->get('/admin/produk')->assertStatus(200);

        // Karyawan is blocked from finance & user management
        $resFinance = $this->actingAs($karyawan)->get('/admin/keuangan');
        $resFinance->assertRedirect('/admin/dashboard');
        $resFinance->assertSessionHas('error');

        $resUser = $this->actingAs($karyawan)->get('/admin/pengguna');
        $resUser->assertRedirect('/admin/dashboard');
        $resUser->assertSessionHas('error');

        // Karyawan is blocked from viewing and mutating promos / discounts
        $resPromoView = $this->actingAs($karyawan)->get('/admin/diskon-promo');
        $resPromoView->assertRedirect('/admin/dashboard');
        $resPromoView->assertSessionHas('error');

        $resDashboard = $this->actingAs($karyawan)->get('/admin/dashboard');
        $resDashboard->assertStatus(200);
        $resDashboard->assertDontSee('/admin/diskon-promo', false);

        $resPromo = $this->actingAs($karyawan)->post('/admin/diskon-promo', [
            'title' => 'Diskon Karyawan Ilegal',
            'type' => 'percent',
            'amount' => 50,
            'duration_days' => 7,
        ]);
        $resPromo->assertRedirect('/admin/dashboard');
        $resPromo->assertSessionHas('error');
    }

    public function test_order_creation_works_without_notes_and_validates_realtime_pickup_hour(): void
    {
        $owner = User::where('role', 'owner')->first();
        $product = \App\Models\Product::first();
        $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
        $todayWib = $nowWib->toDateString();
        $tomorrowWib = $nowWib->copy()->addDay()->toDateString();

        // 1. Order creation succeeds without notes field (using tomorrow's date so all hours are valid)
        $resCreate = $this->actingAs($owner)->post('/admin/pesanan', [
            'customer_name' => 'Pelanggan Test',
            'customer_phone' => '081234567890',
            'delivery_method' => 'pickup',
            'pickup_or_delivery_date' => $tomorrowWib,
            'pickup_time' => '08:00',
            'status' => 'diproses',
            'payment_status' => 'dp',
            'total_amount' => 150000,
            'dp_amount' => 75000,
            'payment_method' => 'qris',
            'items' => [
                [
                    'product_id' => $product?->id,
                    'product_name' => $product?->name ?? 'Buket Mawar Test',
                    'price' => 150000,
                    'quantity' => 1,
                ],
            ],
        ]);
        $resCreate->assertRedirect('/admin/pesanan');
        $resCreate->assertSessionHas('success');
        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Pelanggan Test',
            'pickup_time' => '08:00',
        ]);

        // 2. Future minute today/tomorrow succeeds & deleting order cleans up cash transaction
        $futureTime = $nowWib->copy()->addMinutes(2);
        $resFutureMin = $this->actingAs($owner)->post('/admin/pesanan', [
            'customer_name' => 'Pelanggan Menit Depan',
            'customer_phone' => '08988049690',
            'delivery_method' => 'pickup',
            'pickup_or_delivery_date' => $futureTime->toDateString(),
            'pickup_time' => $futureTime->format('H:i'),
            'status' => 'diproses',
            'payment_status' => 'dp',
            'total_amount' => 120000,
            'dp_amount' => 60000,
            'payment_method' => 'qris',
            'items' => [
                [
                    'product_name' => 'Buket Menit Test',
                    'price' => 120000,
                    'quantity' => 1,
                ],
            ],
        ]);
        $resFutureMin->assertRedirect('/admin/pesanan');
        $resFutureMin->assertSessionHas('success');

        $createdOrder = \App\Models\Order::where('customer_name', 'Pelanggan Menit Depan')->firstOrFail();
        $this->assertDatabaseHas('cash_transactions', ['order_id' => $createdOrder->id]);

        $resDeleteOrder = $this->actingAs($owner)->delete("/admin/pesanan/{$createdOrder->id}");
        $resDeleteOrder->assertSessionHas('success');
        $this->assertDatabaseMissing('orders', ['id' => $createdOrder->id]);
        $this->assertDatabaseMissing('cash_transactions', ['order_id' => $createdOrder->id]);

        // 3. Past/current time for today (WIB) is rejected
        $pastTime = $nowWib->format('H:i');
        $resPast = $this->actingAs($owner)->post('/admin/pesanan', [
            'customer_name' => 'Pelanggan Jam Lewat',
            'customer_phone' => '081234567891',
            'delivery_method' => 'pickup',
            'pickup_or_delivery_date' => $todayWib,
            'pickup_time' => $pastTime,
            'status' => 'diproses',
            'payment_status' => 'lunas',
            'total_amount' => 100000,
            'dp_amount' => 100000,
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_name' => 'Buket Test',
                    'price' => 100000,
                    'quantity' => 1,
                ],
            ],
        ]);
        $resPast->assertSessionHasErrors('pickup_time');

        // 4. WhatsApp number updated across public catalog
        $resPublic = $this->get('/');
        $resPublic->assertSee('628988049690', false);
        $resPublic->assertDontSee('6289605921432', false);
    }

    public function test_material_optional_fields_stock_adjust_and_kelola_delete_work(): void
    {
        $owner = User::where('role', 'owner')->first();

        $cat = \App\Models\MaterialCategory::create(['name' => 'Kain Uji']);
        $unit = \App\Models\MaterialUnit::create(['name' => 'Meter Uji']);

        // Create material without supplier, notes, or cost_per_unit
        $resStore = $this->actingAs($owner)->post('/admin/stok-bahan', [
            'name' => 'Pita Uji',
            'category' => $cat->name,
            'unit' => $unit->name,
            'current_stock' => 4,
            'minimum_stock' => 5,
        ]);
        $resStore->assertSessionHasNoErrors();
        $material = \App\Models\Material::where('name', 'Pita Uji')->firstOrFail();

        // Adjust stock (+6 => 10, then -3 => 7 without notes, then -2 with notes => 5)
        $resAdjustIn = $this->actingAs($owner)->post("/admin/stok-bahan/{$material->id}/adjust", [
            'type' => 'in',
            'quantity' => 6,
        ]);
        $resAdjustIn->assertRedirect();
        $resAdjustIn->assertSessionHas('success');
        $this->assertEquals(10, (float) $material->fresh()->current_stock);

        $resAdjustOut = $this->actingAs($owner)->post("/admin/stok-bahan/{$material->id}/adjust", [
            'type' => 'out',
            'quantity' => 3,
        ]);
        $resAdjustOut->assertRedirect();
        $resAdjustOut->assertSessionHas('success');
        $this->assertEquals(7, (float) $material->fresh()->current_stock);

        $resAdjustOutNotes = $this->actingAs($owner)->post("/admin/stok-bahan/{$material->id}/adjust", [
            'type' => 'out',
            'quantity' => 2,
            'notes' => 'Dipakai untuk buket wisuda',
        ]);
        $resAdjustOutNotes->assertRedirect();
        $this->assertEquals(5, (float) $material->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'material_id' => $material->id,
            'type' => 'out',
            'notes' => 'Dipakai untuk buket wisuda',
        ]);

        // Delete category & unit via JSON (Kelola modal) even if material uses the label
        $this->actingAs($owner)
            ->deleteJson("/admin/stok-bahan/kategori/{$cat->id}")
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('material_categories', ['id' => $cat->id]);

        $this->actingAs($owner)
            ->deleteJson("/admin/stok-bahan/satuan/{$unit->id}")
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('material_units', ['id' => $unit->id]);
    }

    public function test_finance_channels_qris_bank_and_cash_are_strictly_isolated(): void
    {
        $owner = User::where('role', 'owner')->first();

        // Ensure default banks exist (migration seeds Bank BCA & SeaBank)
        if (\App\Models\Bank::count() === 0) {
            \App\Models\Bank::create(['name' => 'Bank BCA', 'code' => 'BCA', 'is_active' => true]);
            \App\Models\Bank::create(['name' => 'SeaBank', 'code' => 'SEABANK', 'is_active' => true]);
        }

        // 1. QRIS transaction (even if stale bank_name is sent) must NOT pollute Bank BCA
        $this->actingAs($owner)->post('/admin/keuangan', [
            'transaction_date' => now('Asia/Jakarta')->toDateString(),
            'type' => 'in',
            'category' => 'Pelunasan Pesanan',
            'amount' => 150000,
            'payment_channel' => 'qris',
            'bank_name' => 'Bank BCA',
            'description' => 'Pembayaran QRIS murni',
        ])->assertRedirect();

        $this->assertDatabaseHas('cash_transactions', [
            'description' => 'Pembayaran QRIS murni',
            'payment_channel' => 'qris',
            'bank_name' => null,
        ]);

        // 2. Bank BCA inflow + SeaBank outflow + Cash outflow
        $this->actingAs($owner)->post('/admin/keuangan', [
            'transaction_date' => now('Asia/Jakarta')->toDateString(),
            'type' => 'in',
            'category' => 'Pelunasan Pesanan',
            'amount' => 200000,
            'payment_channel' => 'transfer_bank',
            'bank_name' => 'Bank BCA',
            'description' => 'Transfer masuk BCA',
        ])->assertRedirect();

        $this->actingAs($owner)->post('/admin/keuangan', [
            'transaction_date' => now('Asia/Jakarta')->toDateString(),
            'type' => 'out',
            'category' => 'Bahan Baku',
            'amount' => 50000,
            'payment_channel' => 'cash',
            'bank_name' => 'Bank BCA',
            'description' => 'Beli pita tunai',
        ])->assertRedirect();

        $res = $this->actingAs($owner)->get('/admin/keuangan');
        $res->assertStatus(200);
        $res->assertViewHas('qrisBalance', 150000);
        $res->assertViewHas('bankBalance', 200000);
        $res->assertViewHas('cashBalance', -50000);
        $res->assertViewHas('netProfit', 300000);
        $res->assertViewHas('bankBreakdown', function ($breakdown) {
            return ($breakdown['Bank BCA'] ?? null) === 200000
                && ($breakdown['SeaBank'] ?? null) === 0;
        });
    }

    public function test_tag_crud_and_multi_select_ai_works(): void
    {
        $owner = User::where('role', 'owner')->first();

        // 1. Tag List
        $this->actingAs($owner)->get('/admin/tags')->assertStatus(200);

        // 2. Tag Create
        $res = $this->actingAs($owner)->post('/admin/tags', [
            'name' => 'Buket Hari Guru',
            'color' => '#88393e',
            'icon' => 'school',
        ]);
        $res->assertRedirect('/admin/tags');
        $this->assertDatabaseHas('tags', ['name' => 'Buket Hari Guru']);

        $tag = \App\Models\Tag::where('name', 'Buket Hari Guru')->first();

        // 3. Tag Update
        $resUpdate = $this->actingAs($owner)->put("/admin/tags/{$tag->id}", [
            'name' => 'Buket Hari Guru Pati',
            'color' => '#ca8a04',
        ]);
        $resUpdate->assertRedirect('/admin/tags');
        $this->assertDatabaseHas('tags', ['name' => 'Buket Hari Guru Pati']);

        // 4. Tag Delete
        $resDelete = $this->actingAs($owner)->delete("/admin/tags/{$tag->id}");
        $resDelete->assertRedirect('/admin/tags');
        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);

        // 5. Multi-select AI budget recommendation
        $resAI = $this->get('/rekomendasi-ai?budget=200000&momen=wisuda,ulang_tahun');
        $resAI->assertStatus(200);
        $resAI->assertSee('Wisuda &amp; Kelulusan', false);
    }

    public function test_logout_works_cleanly_via_get_and_post(): void
    {
        $owner = User::where('role', 'owner')->first();

        // POST logout
        $resPost = $this->actingAs($owner)->post('/logout');
        $resPost->assertRedirect('/login');
        $this->assertGuest();

        // GET logout
        $resGet = $this->actingAs($owner)->get('/logout');
        $resGet->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_unauthenticated_guests_are_strictly_blocked_from_all_admin_routes(): void
    {
        $protectedRoutes = [
            '/admin',
            '/admin/dashboard',
            '/admin/pesanan',
            '/admin/produk',
            '/admin/produk/create',
            '/admin/kategori',
            '/admin/tags',
            '/admin/stok-bahan',
            '/admin/diskon-promo',
            '/admin/keuangan',
            '/admin/pengguna',
        ];

        foreach ($protectedRoutes as $route) {
            $response = $this->get($route);
            // Must redirect to /login
            $response->assertRedirect('/login');
        }
    }

    public function test_authenticated_user_visiting_login_is_redirected_to_dashboard(): void
    {
        $owner = User::where('role', 'owner')->first();

        $response = $this->actingAs($owner)->get('/login');
        $response->assertRedirect('/admin/dashboard');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::create([
            'name' => 'Akun Diberhentikan',
            'username' => 'nonaktif',
            'email' => 'nonaktif@aye.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role' => 'karyawan',
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'username' => 'nonaktif',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_ai_budget_requires_terapkan_button_press(): void
    {
        // 1. Without terapkan: should NOT calculate/render recommendations
        $resWithout = $this->get('/rekomendasi-ai?budget=150000&kategori=buket-satin&momen=wisuda');
        $resWithout->assertStatus(200);
        $resWithout->assertViewHas('hasApplied', false);
        $resWithout->assertSee('Tentukan Preferensi Buket Anda', false);

        // 2. With terapkan: should render recommendations
        $resWith = $this->get('/rekomendasi-ai?terapkan=1&budget=150000&kategori=buket-satin&momen=wisuda');
        $resWith->assertStatus(200);
        $resWith->assertViewHas('hasApplied', true);
        $resWith->assertSee('Hasil Rekomendasi Cerdas', false);
    }

    public function test_catalog_shows_clean_prices_and_no_rumah_branding(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Verify (Rumah) is completely eradicated from HTML
        $content = $response->getContent();
        $this->assertStringNotContainsString('(Rumah)', $content);
        $this->assertStringNotContainsString('toko rumah', $content);
        $this->assertStringNotContainsString('di rumah', $content);

        // Verify official store title
        $response->assertSee('Toko AYE Bouquet Pati', false);
        $response->assertSee('Ambil langsung di toko', false);
    }

    public function test_product_detail_json_api_works(): void
    {
        $product = \App\Models\Product::first();
        $this->assertNotNull($product);

        $response = $this->get('/produk/' . $product->slug);
        $response->assertStatus(200);
        $response->assertJsonPath('name', $product->name);
    }

    public function test_groq_ai_service_and_endpoints_work(): void
    {
        $groqService = app(\App\Services\GroqService::class);
        $this->assertInstanceOf(\App\Services\GroqService::class, $groqService);

        // Test Groq AI advice endpoint
        $resAdvice = $this->postJson('/ai/recommendation-advice', [
            'budget' => 150000,
            'momen' => 'wisuda',
            'category' => 'buket-satin',
        ]);
        $resAdvice->assertStatus(200);
        $resAdvice->assertJsonStructure(['success', 'advice']);

        // Test Groq AI description endpoint as authenticated user
        $user = \App\Models\User::first();
        $resDesc = $this->actingAs($user)->postJson('/admin/ai/generate-description', [
            'name' => 'Buket Mawar Cantik',
            'category' => 'Buket Bunga',
            'price' => 100000,
        ]);
        $resDesc->assertStatus(200);
        $resDesc->assertJsonStructure(['success', 'description']);
    }
}
