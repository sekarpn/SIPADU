<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('surat_number', 100)->nullable()->after('surat_path');
            $table->date('surat_date')->nullable()->after('surat_number');
        });
    }
    public function down(): void {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['surat_number', 'surat_date']);
        });
    }
};
