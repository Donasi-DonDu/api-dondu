<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fundraiser_applications')) {
            return;
        }

        Schema::table('fundraiser_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('fundraiser_applications', 'application_number')) {
                $table->string('application_number', 30)->nullable()->unique()->after('user_id');
            }

            if (! Schema::hasColumn('fundraiser_applications', 'birth_place')) {
                $table->string('birth_place', 100)->nullable()->after('nik');
            }

            if (! Schema::hasColumn('fundraiser_applications', 'birth_date')) {
                $table->date('birth_date')->nullable()->after('birth_place');
            }

            if (! Schema::hasColumn('fundraiser_applications', 'phone')) {
                $table->string('phone', 25)->nullable()->after('birth_date');
            }

            if (! Schema::hasColumn('fundraiser_applications', 'ktp_address')) {
                $table->text('ktp_address')->nullable()->after('phone');
            }

            if (! Schema::hasColumn('fundraiser_applications', 'gender')) {
                $table->string('gender', 20)->nullable()->after('ktp_address');
            }

            if (! Schema::hasColumn('fundraiser_applications', 'bank_name')) {
                $table->string('bank_name', 100)->nullable();
            }

            if (! Schema::hasColumn('fundraiser_applications', 'bank_account_number')) {
                $table->string('bank_account_number', 50)->nullable();
            }

            if (! Schema::hasColumn('fundraiser_applications', 'bank_account_holder')) {
                $table->string('bank_account_holder', 150)->nullable()->after('bank_account_number');
            }

            if (! Schema::hasColumn('fundraiser_applications', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('agreed_terms');
            }

            if (! Schema::hasColumn('fundraiser_applications', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable()->after('email_verified_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('fundraiser_applications')) {
            return;
        }

        Schema::table('fundraiser_applications', function (Blueprint $table): void {
            if (Schema::hasColumn('fundraiser_applications', 'application_number')) {
                $table->dropUnique(['application_number']);
            }

            $columns = array_values(array_filter([
                'application_number',
                'birth_place',
                'birth_date',
                'phone',
                'ktp_address',
                'gender',
                'bank_account_holder',
                'email_verified_at',
                'submitted_at',
            ], fn (string $column): bool => Schema::hasColumn('fundraiser_applications', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
