<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('password_otps', 'otps');
    }

    public function down(): void
    {
        Schema::rename('otps', 'password_otps');
    }
};