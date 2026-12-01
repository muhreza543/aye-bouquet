<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_holder')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed default initial banks: strictly Bank BCA and SeaBank
        DB::table('banks')->insert([
            [
                'name' => 'Bank BCA',
                'code' => 'BCA',
                'account_number' => null,
                'account_holder' => 'AYE Bouquet & Gift Pati',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'SeaBank',
                'code' => 'SEABANK',
                'account_number' => null,
                'account_holder' => 'AYE Bouquet & Gift Pati',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banks');
    }
};
