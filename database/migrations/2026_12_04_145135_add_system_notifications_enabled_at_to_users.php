<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('system_notifications_enabled_at')->nullable()->after('system_notifications');
        });

        DB::table('users')
            ->where('system_notifications', true)
            ->update(['system_notifications_enabled_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('system_notifications_enabled_at');
        });
    }
};
