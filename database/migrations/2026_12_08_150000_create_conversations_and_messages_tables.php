<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->restrictOnDelete();
            $table->foreignId('donor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('fundraiser_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('donor_favorite_at')->nullable();
            $table->timestamp('fundraiser_favorite_at')->nullable();
            $table->timestamp('donor_archived_at')->nullable();
            $table->timestamp('fundraiser_archived_at')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'donor_id']);
            $table->index(['donor_id', 'last_message_at']);
            $table->index(['fundraiser_id', 'last_message_at']);
        });

        Schema::create('messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->restrictOnDelete();
            $table->text('content');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};
