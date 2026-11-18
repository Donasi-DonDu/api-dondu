<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('money_donations')) {
            Schema::create('money_donations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('campaign_id')->constrained('campaigns')->restrictOnDelete();
                $table->string('transaction_code', 100)->unique();
                $table->decimal('amount', 15, 2);
                $table->string('donor_name', 150);
                $table->boolean('is_anonymous')->default(false);
                $table->text('message')->nullable();
                $table->enum('payment_status', ['pending', 'paid', 'expired', 'failed'])->default('pending');
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('money_donations');
    }
};
