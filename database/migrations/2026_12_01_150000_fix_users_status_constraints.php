<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_account_status_check');
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_fundraiser_status_check');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('account_status', 50)->default('active')->change();
            $table->string('fundraiser_status', 50)->nullable()->change();
        });

        DB::table('users')->where('account_status', 'aktif')->update(['account_status' => 'active']);
        DB::table('users')->where('account_status', 'tidak_aktif')->update(['account_status' => 'inactive']);
        DB::table('users')->where('account_status', 'perlu_ditinjau')->update(['account_status' => 'under_review']);
        DB::table('users')->where('fundraiser_status', 'menunggu_verifikasi')->update(['fundraiser_status' => 'pending_verification']);
        DB::table('users')->where('fundraiser_status', 'perlu_perbaikan')->update(['fundraiser_status' => 'revision_needed']);
        DB::table('users')->where('fundraiser_status', 'ditolak')->update(['fundraiser_status' => 'rejected']);
    }

    public function down(): void
    {
        // Status columns remain strings to preserve compatibility with current enum values.
    }
};
