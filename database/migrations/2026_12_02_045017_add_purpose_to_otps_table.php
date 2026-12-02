<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('otps', function (Blueprint $table): void {
            $table->string('purpose', 50)->default('registration')->after('email');
            $table->dropUnique(['email']);
            $table->unique(['email', 'purpose']);
        });

        DB::table('otps')->whereNull('purpose')->update(['purpose' => 'registration']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('otps', function (Blueprint $table): void {
            $table->dropUnique(['email', 'purpose']);
            $table->dropColumn('purpose');
            $table->unique('email');
        });
    }
};
