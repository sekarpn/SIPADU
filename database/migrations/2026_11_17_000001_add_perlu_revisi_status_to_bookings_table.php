
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                ALTER TABLE bookings
                ALTER COLUMN status TYPE VARCHAR(30)
                USING status::VARCHAR(30)
            ");

            DB::statement("
                ALTER TABLE bookings
                ALTER COLUMN status SET DEFAULT 'Pending'
            ");

            DB::statement("
                ALTER TABLE bookings
                ALTER COLUMN status SET NOT NULL
            ");
        } else {
            DB::statement("
                ALTER TABLE bookings
                MODIFY status ENUM(
                    'Pending',
                    'Disetujui',
                    'Ditolak',
                    'Perlu Revisi',
                    'Dibatalkan'
                ) NOT NULL DEFAULT 'Pending'
            ");
        }
    }

    public function down(): void
    {
        DB::table('bookings')
            ->where('status', 'Perlu Revisi')
            ->update(['status' => 'Pending']);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                ALTER TABLE bookings
                ALTER COLUMN status TYPE VARCHAR(30)
                USING status::VARCHAR(30)
            ");

            DB::statement("
                ALTER TABLE bookings
                ALTER COLUMN status SET DEFAULT 'Pending'
            ");
        } else {
            DB::statement("
                ALTER TABLE bookings
                MODIFY status ENUM(
                    'Pending',
                    'Disetujui',
                    'Ditolak',
                    'Dibatalkan'
                ) NOT NULL DEFAULT 'Pending'
            ");
        }
    }
};
