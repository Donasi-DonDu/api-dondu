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
                Schema::table('campaigns', function (Blueprint $table) {
                    $table->dropUnique(['slug']);
                });
                Schema::table('campaigns', function (Blueprint $table) {
                    $table->dropColumn('slug');
                });
            }

            if (! Schema::hasColumn('campaigns', 'donor_count')) {
                Schema::table('campaigns', function (Blueprint $table) {
                    $table->unsignedInteger('donor_count')->default(0);
                });
            }
        }

        if (Schema::hasTable('locations') && Schema::hasColumn('locations', 'campaign_id')) {
            Schema::table('locations', function (Blueprint $table) {
                $table->unsignedBigInteger('campaign_id')->nullable()->change();
            });
        }

        if (Schema::hasTable('item_donation_locations') && Schema::hasColumn('item_donation_locations', 'dropoff_schedule')) {
            Schema::table('item_donation_locations', function (Blueprint $table) {
                $table->dateTime('dropoff_schedule')->nullable()->change();
            });
        }

        Schema::dropIfExists('catalog_comments');

        // Update item_categories table - add unit column
        if (Schema::hasTable('item_categories')) {
            Schema::table('item_categories', function (Blueprint $table) {
                if (! Schema::hasColumn('item_categories', 'unit')) {
                    $table->string('unit', 50)->nullable();
                }
            });
        }

        // Update item_donations table - add requirement_id column
        if (Schema::hasTable('item_donations')) {
            Schema::table('item_donations', function (Blueprint $table) {
                if (! Schema::hasColumn('item_donations', 'donation_code')) {
                    $table->string('donation_code')->nullable()->unique();
                }
                if (! Schema::hasColumn('item_donations', 'metadata')) {
                    $table->json('metadata')->nullable();
                }
                if (! Schema::hasColumn('item_donations', 'requirement_id')) {
                    $table->foreignId('requirement_id')->nullable()->constrained('campaign_item_requirements', 'id')->nullOnDelete();
                }
            });
        }

        // Update withdrawals table - add bank_account_name, reviewed_at, and transfer_reference columns
        if (Schema::hasTable('withdrawals')) {
            Schema::table('withdrawals', function (Blueprint $table) {
                if (! Schema::hasColumn('withdrawals', 'bank_account_name')) {
                    $table->string('bank_account_name', 150)->nullable()->after('bank_account_number');
                }
                if (! Schema::hasColumn('withdrawals', 'reviewed_at')) {
                    $table->timestamp('reviewed_at')->nullable()->after('processed_at');
                }
                if (! Schema::hasColumn('withdrawals', 'transfer_reference')) {
                    $table->string('transfer_reference', 100)->nullable()->after('reviewed_at');
                }
            });
        }

        // Update usage_reports table - add withdrawal_id, report_type, and items_distributed columns
        if (Schema::hasTable('usage_reports')) {
            Schema::table('usage_reports', function (Blueprint $table) {
                if (! Schema::hasColumn('usage_reports', 'withdrawal_id')) {
                    $table->foreignId('withdrawal_id')->nullable()->constrained('withdrawals', 'id')->nullOnDelete();
                }
                if (! Schema::hasColumn('usage_reports', 'report_type')) {
                    $table->string('report_type')->default('money');
                }
                if (! Schema::hasColumn('usage_reports', 'items_distributed')) {
                    $table->unsignedInteger('items_distributed')->nullable();
                }
            });
        }

        // Update money_donations table - add payment_method, payment_url, paid_at, expired_at columns
        if (Schema::hasTable('money_donations')) {
            Schema::table('money_donations', function (Blueprint $table) {
                if (! Schema::hasColumn('money_donations', 'payment_code')) {
                    $table->string('payment_code')->nullable();
                }
                if (! Schema::hasColumn('money_donations', 'payment_method')) {
                    $table->string('payment_method')->nullable();
                }
                if (! Schema::hasColumn('money_donations', 'payment_url')) {
                    $table->string('payment_url')->nullable();
                }
                if (! Schema::hasColumn('money_donations', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable();
                }
                if (! Schema::hasColumn('money_donations', 'expired_at')) {
                    $table->timestamp('expired_at')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn('donor_count');
            $table->string('slug', 220)->nullable()->unique()->after('title');
        });
        Schema::table('item_categories', function (Blueprint $table) {
            $table->dropColumn('unit');
        });
        Schema::table('item_donations', function (Blueprint $table) {
            $table->dropForeign(['requirement_id']);
            $table->dropUnique(['donation_code']);
            $table->dropColumn(['requirement_id', 'donation_code', 'metadata']);
        });
        Schema::table('withdrawals', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('withdrawals', 'bank_account_name') ? 'bank_account_name' : null,
                Schema::hasColumn('withdrawals', 'reviewed_at') ? 'reviewed_at' : null,
                Schema::hasColumn('withdrawals', 'transfer_reference') ? 'transfer_reference' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
        Schema::table('usage_reports', function (Blueprint $table) {
            $table->dropForeign(['withdrawal_id']);
            $table->dropColumn(['withdrawal_id', 'report_type', 'items_distributed']);
        });
        Schema::table('money_donations', function (Blueprint $table) {
            $table->dropColumn(['payment_code', 'payment_method', 'payment_url', 'paid_at', 'expired_at']);
        });
    }
};
