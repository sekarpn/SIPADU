
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bookings MODIFY status ENUM('Pending', 'Disetujui', 'Ditolak', 'Perlu Revisi', 'Dibatalkan') NOT NULL DEFAULT 'Pending'");
        } else {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('status')->default('Pending')->change();
            });
        }
    }

    public function down(): void
    {
        DB::table('bookings')
            ->where('status', 'Perlu Revisi')
            ->update(['status' => 'Pending']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bookings MODIFY status ENUM('Pending', 'Disetujui', 'Ditolak', 'Dibatalkan') NOT NULL DEFAULT 'Pending'");
        } else {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('status')->default('Pending')->change();
            });
        }
    }
};
