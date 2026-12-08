<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_order_form_uses_optional_time_input_and_defaults_empty_pickup_time_to_fleksibel(): void
    {
        $owner = User::where('role', 'owner')->first() ?? User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $this->actingAs($owner);

        $page = $this->get('/admin/pesanan');
        $page->assertStatus(200);
        $page->assertSee('<input type="time" name="pickup_time" id="createPickupTime"', false);
        $page->assertSee('<input type="time" name="pickup_time" id="modalPickupTime"', false);

        $tomorrow = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        $response = $this->post('/admin/pesanan', [
            'customer_name' => 'Siti Aisyah',
            'customer_phone' => '081234567890',
            'delivery_method' => 'pickup',
            'pickup_or_delivery_date' => $tomorrow,
            'pickup_time' => '',
            'status' => 'diproses',
            'payment_status' => 'belum_lunas',
            'total_amount' => 100000,
            'payment_method' => 'qris',
            'items' => [
                [
                    'product_name' => 'Buket Mawar',
                    'price' => 100000,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertRedirect('/admin/pesanan');

        $order = Order::where('customer_name', 'Siti Aisyah')->firstOrFail();
        $this->assertSame('fleksibel', $order->pickup_time);

        $ordersPage = $this->get('/admin/pesanan');
        $ordersPage->assertStatus(200);
        $ordersPage->assertSee('Fleksibel');
        $ordersPage->assertDontSee('fleksibel WIB');
        $ordersPage->assertSee('no-negative-number', false);
        $ordersPage->assertSee('preventInvalidNumberKey', false);

        $invoicePage = $this->get("/admin/pesanan/{$order->id}/invoice");
        $invoicePage->assertStatus(200);
        $invoicePage->assertSee('Jam: Fleksibel');
        $invoicePage->assertDontSee('fleksibel WIB');
    }

    public function test_order_blocks_past_date_and_one_minute_before_now_today_while_allowing_now_and_future_dates(): void
    {
        $owner = User::where('role', 'owner')->first() ?? User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $this->actingAs($owner);

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 14, 0, 0, 'Asia/Jakarta'));

        try {
            $basePayload = [
                'customer_name' => 'Test Jam',
                'customer_phone' => '081234567890',
                'delivery_method' => 'pickup',
                'status' => 'diproses',
                'payment_status' => 'belum_lunas',
                'total_amount' => 100000,
                'payment_method' => 'qris',
                'items' => [
                    [
                        'product_name' => 'Buket Mawar',
                        'price' => 100000,
                        'quantity' => 1,
                    ],
                ],
            ];

            // 1. Past date (7 Dec) must be rejected
            $pastDateResp = $this->post('/admin/pesanan', array_merge($basePayload, [
                'pickup_or_delivery_date' => '2026-12-07',
                'pickup_time' => '15:00',
            ]));
            $pastDateResp->assertSessionHasErrors('pickup_or_delivery_date');

            // 2. Today (8 Dec) at 13:59 (1 minute ago) must be rejected
            $pastTimeResp = $this->post('/admin/pesanan', array_merge($basePayload, [
                'pickup_or_delivery_date' => '2026-12-08',
                'pickup_time' => '13:59',
            ]));
            $pastTimeResp->assertSessionHasErrors('pickup_time');

            // 3. Today (8 Dec) at 14:01 (after current time) must be accepted
            $nowTimeResp = $this->post('/admin/pesanan', array_merge($basePayload, [
                'customer_name' => 'Test Jam Sekarang',
                'pickup_or_delivery_date' => '2026-12-08',
                'pickup_time' => '14:01',
            ]));
            $nowTimeResp->assertSessionHasNoErrors();
            $nowTimeResp->assertRedirect('/admin/pesanan');

            // 4. Future date (9 Dec) with early morning time (06:00) must be accepted freely
            $futureResp = $this->post('/admin/pesanan', array_merge($basePayload, [
                'customer_name' => 'Test Tanggal Maju',
                'pickup_or_delivery_date' => '2026-12-09',
                'pickup_time' => '06:00',
            ]));
            $futureResp->assertSessionHasNoErrors();
            $futureResp->assertRedirect('/admin/pesanan');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_order_update_preserves_or_sets_fleksibel_properly(): void
    {
        $owner = User::where('role', 'owner')->first() ?? User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $this->actingAs($owner);

        $tomorrow = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        $this->post('/admin/pesanan', [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081298765432',
            'delivery_method' => 'pickup',
            'pickup_or_delivery_date' => $tomorrow,
            'pickup_time' => '15:30',
            'status' => 'diproses',
            'payment_status' => 'belum_lunas',
            'total_amount' => 150000,
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_name' => 'Buket Snack',
                    'price' => 150000,
                    'quantity' => 1,
                ],
            ],
        ])->assertRedirect('/admin/pesanan');

        $order = Order::where('customer_name', 'Budi Santoso')->firstOrFail();
        $this->assertSame('15:30', $order->pickup_time);

        // Inline florist assignment without pickup_time keeps '15:30'
        $this->put("/admin/pesanan/{$order->id}", [
            'status' => 'diproses',
            'payment_status' => 'belum_lunas',
            'assigned_florist_id' => $owner->id,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('15:30', $order->pickup_time);

        // Modal update with empty pickup_time sets 'fleksibel'
        $this->put("/admin/pesanan/{$order->id}", [
            'status' => 'siap_diambil',
            'payment_status' => 'lunas',
            'pickup_or_delivery_date' => $tomorrow,
            'pickup_time' => '',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('fleksibel', $order->pickup_time);
    }

    public function test_ai_recommendation_page_supports_multi_select_categories(): void
    {
        $catA = Category::create([
            'name' => 'Kategori Alpha',
            'slug' => 'kategori-alpha',
            'is_active' => true,
            'display_order' => 91,
        ]);
        $catB = Category::create([
            'name' => 'Kategori Beta',
            'slug' => 'kategori-beta',
            'is_active' => true,
            'display_order' => 92,
        ]);
        $catC = Category::create([
            'name' => 'Kategori Gamma',
            'slug' => 'kategori-gamma',
            'is_active' => true,
            'display_order' => 93,
        ]);

        Product::create([
            'category_id' => $catA->id,
            'name' => 'Produk Alpha Spesial',
            'slug' => 'produk-alpha-spesial',
            'price' => 120000,
            'status' => 'tersedia',
            'description' => 'Alpha test product',
        ]);
        Product::create([
            'category_id' => $catB->id,
            'name' => 'Produk Beta Spesial',
            'slug' => 'produk-beta-spesial',
            'price' => 130000,
            'status' => 'tersedia',
            'description' => 'Beta test product',
        ]);
        Product::create([
            'category_id' => $catC->id,
            'name' => 'Produk Gamma Spesial',
            'slug' => 'produk-gamma-spesial',
            'price' => 140000,
            'status' => 'tersedia',
            'description' => 'Gamma test product',
        ]);

        $page = $this->get('/rekomendasi-ai');
        $page->assertStatus(200);
        $page->assertSee('toggleCategory(', false);
        $page->assertSee('id="categoryInput"', false);
        $page->assertSee('Multi-Select Aktif');

        $filtered = $this->get('/rekomendasi-ai?budget=200000&kategori=kategori-alpha,kategori-beta&momen=semua&terapkan=1');
        $filtered->assertStatus(200);
        $filtered->assertSee('Produk Alpha Spesial');
        $filtered->assertSee('Produk Beta Spesial');
        $filtered->assertDontSee('Produk Gamma Spesial');
    }
}
