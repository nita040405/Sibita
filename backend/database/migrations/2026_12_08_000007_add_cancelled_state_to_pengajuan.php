<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add a terminal state so student cancellations release reservations
        // without deleting the historical submission row.
        DB::statement("ALTER TABLE `pengajuan` MODIFY `status` ENUM('menunggu', 'disetujui', 'ditolak', 'dibatalkan') NOT NULL DEFAULT 'menunggu'");
    }

    public function down(): void
    {
        if (DB::table('pengajuan')->where('status', 'dibatalkan')->exists()) {
            throw new \RuntimeException('Cannot remove the dibatalkan state while cancelled submissions exist.');
        }

        DB::statement("ALTER TABLE `pengajuan` MODIFY `status` ENUM('menunggu', 'disetujui', 'ditolak') NOT NULL DEFAULT 'menunggu'");
    }
};
