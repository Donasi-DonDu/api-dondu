<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('registration_tokens')) {
            Schema::create('registration_tokens', function (Blueprint $table) {
                $table->string('email', 150)->primary();
                $table->string('token', 64)->index();
                $table->timestamp('created_at')->nullable();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_tokens');
    }
};
