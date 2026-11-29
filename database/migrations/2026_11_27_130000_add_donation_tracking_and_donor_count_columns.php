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
        if (Schema::hasTable('campaigns')) {
            if (Schema::hasColumn('campaigns', 'slug')) {
                if (Schema::hasIndex('campaigns', ['slug'], 'unique')) {
                    Schema::table('campaigns', function (Blueprint $table): void {
                        $table->dropUnique(['slug']);
                    });
                }

                Schema::table('campaigns', function (Blueprint $table): void {
                    $table->dropColumn('slug');
                });
            }

            if (! Schema::hasColumn('campaigns', 'donor_count')) {
                Schema::table('campaigns', function (Blueprint $table): void {
                    $table->unsignedInteger('donor_count')->default(0);
                });
            }
        }

        if (Schema::hasTable('item_donations')) {
            Schema::table('item_donations', function (Blueprint $table): void {
                if (! Schema::hasColumn('item_donations', 'donation_code')) {
                    $table->string('donation_code')->nullable()->unique();
                }

                if (! Schema::hasColumn('item_donations', 'metadata')) {
                    $table->json('metadata')->nullable();
                }
            });
        }

        if (Schema::hasTable('money_donations') && ! Schema::hasColumn('money_donations', 'payment_code')) {
            Schema::table('money_donations', function (Blueprint $table): void {
                $table->string('payment_code')->nullable();
            });
        }

        if (Schema::hasTable('item_donation_locations') && Schema::hasColumn('item_donation_locations', 'dropoff_schedule')) {
            Schema::table('item_donation_locations', function (Blueprint $table): void {
                $table->dateTime('dropoff_schedule')->nullable()->change();
            });
        }

        if (Schema::hasTable('locations') && Schema::hasColumn('locations', 'campaign_id')) {
            Schema::table('locations', function (Blueprint $table): void {
                $table->unsignedBigInteger('campaign_id')->nullable()->change();
            });
        }

        Schema::dropIfExists('catalog_comments');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('campaigns') && Schema::hasColumn('campaigns', 'donor_count')) {
            Schema::table('campaigns', function (Blueprint $table): void {
                $table->dropColumn('donor_count');
            });
        }

        if (Schema::hasTable('item_donations')) {
            if (Schema::hasColumn('item_donations', 'donation_code')) {
                if (Schema::hasIndex('item_donations', ['donation_code'], 'unique')) {
                    Schema::table('item_donations', function (Blueprint $table): void {
                        $table->dropUnique(['donation_code']);
                    });
                }

                Schema::table('item_donations', function (Blueprint $table): void {
                    $table->dropColumn('donation_code');
                });
            }

            if (Schema::hasColumn('item_donations', 'metadata')) {
                Schema::table('item_donations', function (Blueprint $table): void {
                    $table->dropColumn('metadata');
                });
            }
        }

        if (Schema::hasTable('money_donations') && Schema::hasColumn('money_donations', 'payment_code')) {
            Schema::table('money_donations', function (Blueprint $table): void {
                $table->dropColumn('payment_code');
            });
        }
    }
};
