<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('encrypted_password')->nullable()->after('password');
            $table->string('security_pin')->nullable()->after('encrypted_password');
        });

        // Set default initial PIN 123456 for existing owners, and encrypt known passwords
        $users = DB::table('users')->get();
        foreach ($users as $user) {
            $updates = [];
            if ($user->role === 'owner') {
                $updates['security_pin'] = Hash::make('123456');
            }
            // For initial users seeded with default password 'password'
            $updates['encrypted_password'] = Crypt::encryptString('password');
            DB::table('users')->where('id', $user->id)->update($updates);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['encrypted_password', 'security_pin']);
        });
    }
};
