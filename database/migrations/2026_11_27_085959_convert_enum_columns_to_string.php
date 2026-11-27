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
        foreach ($this->columns() as $definition) {
            [$table, $column] = [$definition['table'], $definition['column']];

            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            if (DB::getDriverName() === 'pgsql') {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_{$column}_check");
            }

            Schema::table($table, function (Blueprint $blueprint) use ($definition): void {
                $columnDefinition = $blueprint->string($definition['column'], $definition['length']);

                if ($definition['nullable']) {
                    $columnDefinition->nullable();
                }

                if (array_key_exists('default', $definition)) {
                    $columnDefinition->default($definition['default']);
                }

                $columnDefinition->change();
            });

            foreach ($definition['map'] as $legacyValue => $newValue) {
                DB::table($table)->where($column, $legacyValue)->update([$column => $newValue]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Columns stay as strings: restoring ENUM types is not portable between MySQL and PostgreSQL.
    }

    /**
     * Former ENUM columns with their target string definition and legacy value mapping.
     *
     * @return array<int, array{table: string, column: string, length: int, nullable: bool, default?: string, map: array<string, string>}>
     */
    private function columns(): array
    {
        $verification = [
            'menunggu_verifikasi' => 'pending_verification',
            'perlu_perbaikan' => 'revision_needed',
            'ditolak' => 'rejected',
        ];

        return [
            [
                'table' => 'users',
                'column' => 'account_status',
                'length' => 50,
                'nullable' => false,
                'default' => 'active',
                'map' => ['aktif' => 'active', 'tidak_aktif' => 'inactive', 'perlu_ditinjau' => 'under_review'],
            ],
            [
                'table' => 'users',
                'column' => 'fundraiser_status',
                'length' => 50,
                'nullable' => true,
                'map' => $verification,
            ],
            [
                'table' => 'fundraiser_applications',
                'column' => 'status',
                'length' => 30,
                'nullable' => false,
                'default' => 'pending_verification',
                'map' => $verification,
            ],
            [
                'table' => 'campaigns',
                'column' => 'status',
                'length' => 30,
                'nullable' => false,
                'default' => 'draft',
                'map' => $verification + ['aktif' => 'active', 'selesai' => 'completed'],
            ],
            [
                'table' => 'campaigns',
                'column' => 'donation_type',
                'length' => 20,
                'nullable' => false,
                'default' => 'both',
                'map' => ['uang' => 'money', 'barang' => 'item', 'keduanya' => 'both'],
            ],
            [
                'table' => 'item_categories',
                'column' => 'type',
                'length' => 20,
                'nullable' => false,
                'map' => ['makanan' => 'food', 'barang' => 'goods'],
            ],
            [
                'table' => 'item_donations',
                'column' => 'status',
                'length' => 30,
                'nullable' => false,
                'default' => 'scheduled',
                'map' => ['pending' => 'scheduled', 'verified' => 'received', 'completed' => 'distributed'],
            ],
            [
                'table' => 'item_donation_locations',
                'column' => 'status',
                'length' => 30,
                'nullable' => false,
                'default' => 'waiting_delivery',
                'map' => ['pending' => 'waiting_delivery'],
            ],
            [
                'table' => 'item_claims',
                'column' => 'status',
                'length' => 30,
                'nullable' => false,
                'default' => 'pending_approval',
                'map' => ['pending' => 'pending_approval'],
            ],
            [
                'table' => 'withdrawals',
                'column' => 'status',
                'length' => 30,
                'nullable' => false,
                'default' => 'pending',
                'map' => ['approved' => 'pending', 'transferred' => 'disbursed'],
            ],
        ];
    }
};
