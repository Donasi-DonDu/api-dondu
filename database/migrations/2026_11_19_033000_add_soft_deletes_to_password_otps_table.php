<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('password_otps') && ! Schema::hasColumn('password_otps', 'deleted_at')) {
            Schema::table('password_otps', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('password_otps') && Schema::hasColumn('password_otps', 'deleted_at')) {
            Schema::table('password_otps', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
