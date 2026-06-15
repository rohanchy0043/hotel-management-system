<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('guest_name')->nullable();
            $table->string('guest_email')->nullable()->index();
            $table->string('guest_phone', 40)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('reservations')->whereNull('user_id')->exists()) {
            throw new \RuntimeException('Guest reservations must be migrated to customer accounts before this migration can be rolled back.');
        }

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex(['guest_email']);
            $table->dropColumn(['guest_name', 'guest_email', 'guest_phone']);
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
