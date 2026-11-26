<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE campaigns DROP CONSTRAINT IF EXISTS campaigns_status_check');
            DB::statement("ALTER TABLE campaigns ADD CONSTRAINT campaigns_status_check CHECK (status IN ('draft', 'menunggu_verifikasi', 'aktif', 'selesai', 'ditolak', 'perlu_perbaikan'))");
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE campaigns MODIFY status ENUM('draft', 'menunggu_verifikasi', 'aktif', 'selesai', 'ditolak', 'perlu_perbaikan') NOT NULL DEFAULT 'draft'");
        }
    }

    public function down(): void
    {
        // PostgreSQL enum values cannot be removed safely without recreating the type.
    }
};
