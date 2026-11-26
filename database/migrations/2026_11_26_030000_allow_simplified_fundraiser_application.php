<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fundraiser_applications')) {
            Schema::table('fundraiser_applications', function (Blueprint $table): void {
                $table->string('bank_name', 100)->nullable()->change();
                $table->string('bank_account_number', 50)->nullable()->change();
                $table->string('bank_account_name', 150)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fundraiser_applications')) {
            Schema::table('fundraiser_applications', function (Blueprint $table): void {
                $table->string('bank_name', 100)->nullable(false)->change();
                $table->string('bank_account_number', 50)->nullable(false)->change();
                $table->string('bank_account_name', 150)->nullable(false)->change();
            });
        }
    }
};
