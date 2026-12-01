<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Categories
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->default('local_florist');
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Products
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('strike_price')->nullable();
            $table->unsignedBigInteger('cost_price')->nullable(); // HPP
            $table->integer('stock')->default(10);
            $table->enum('status', ['tersedia', 'preorder', 'habis'])->default('tersedia');
            $table->string('estimated_days')->default('1 hari');
            $table->string('image')->nullable();
            $table->string('tags')->nullable();
            $table->json('variations')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_ai_recommended')->default(true);
            $table->json('recommended_moments')->nullable();
            $table->timestamps();
        });

        // 3. Orders
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->text('customer_address')->nullable();
            $table->enum('delivery_method', ['pickup', 'delivery'])->default('pickup');
            $table->date('order_date')->default(now());
            $table->date('pickup_or_delivery_date');
            $table->string('pickup_time')->nullable();
            $table->text('greeting_card')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['menunggu_pembayaran', 'diproses', 'siap_diambil', 'selesai', 'dibatalkan'])->default('diproses');
            $table->enum('payment_status', ['belum_lunas', 'dp', 'lunas'])->default('dp');
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('dp_amount')->default(0);
            $table->string('payment_method')->default('bca');
            $table->string('bank_name')->nullable();
            $table->string('transfer_proof')->nullable();
            $table->foreignId('assigned_florist_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 4. Order Items
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->unsignedBigInteger('price');
            $table->integer('quantity')->default(1);
            $table->unsignedBigInteger('subtotal');
            $table->string('variation_notes')->nullable();
            $table->timestamps();
        });

        // 5. Materials (Stok Bahan Baku)
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('Pita & Kain'); // Pita & Kain, Kertas Cellophane, Bunga Artificial, Aksesoris & Kerangka
            $table->decimal('current_stock', 10, 2)->default(0);
            $table->decimal('minimum_stock', 10, 2)->default(5);
            $table->string('unit')->default('Roll'); // Roll, Lembar, Tangkai, Pcs, Dus
            $table->unsignedBigInteger('cost_per_unit')->default(0);
            $table->string('supplier')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 6. Stock Movements
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['in', 'out'])->default('in');
            $table->decimal('quantity', 10, 2);
            $table->string('notes')->nullable();
            $table->string('created_by')->nullable();
            $table->timestamps();
        });

        // 7. Cash Transactions (Keuangan Kas & Mutasi)
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->enum('type', ['in', 'out'])->default('in');
            $table->string('category'); // Pelunasan Buket, DP Pesanan, Bahan Baku, Operasional, Packaging, dll
            $table->unsignedBigInteger('amount');
            $table->string('payment_channel')->default('transfer_bank'); // transfer_bank, qris, cash
            $table->string('bank_name')->nullable();
            $table->string('transfer_proof')->nullable();
            $table->text('description');
            $table->string('reference_number')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // 8. Promo / Discounts (Diskon Produk & Flash Sale)
        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable()->unique();
            $table->string('title');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->enum('type', ['percent', 'fixed'])->default('percent');
            $table->unsignedBigInteger('amount'); // e.g. 20 (for 20%) or 15000 (for Rp 15.000)
            $table->integer('duration_days')->default(3);
            $table->unsignedBigInteger('min_purchase')->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->integer('quota')->default(100);
            $table->integer('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promos');
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
