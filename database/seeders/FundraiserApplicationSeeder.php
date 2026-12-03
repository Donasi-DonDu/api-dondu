<?php

namespace Database\Seeders;

use App\Models\FundraiserApplication;
use Illuminate\Database\Seeder;

class FundraiserApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $donors = UserSeeder::$donors;

        // Pending application
        FundraiserApplication::factory()->create(['user_id' => $donors[0]->id]);

        // Revision needed
        FundraiserApplication::factory()
            ->revisionNeeded()
            ->create([
                'user_id' => $donors[1]->id,
                'admin_notes' => 'Foto KTP buram, harap upload ulang.',
            ]);

        // Rejected
        FundraiserApplication::factory()
            ->rejected()
            ->create([
                'user_id' => $donors[2]->id,
                'admin_notes' => 'NIK tidak sesuai dengan identitas.',
            ]);

        // Linked to approved fundraisers
        foreach (UserSeeder::$fundraisers as $fundraiser) {
            if (! FundraiserApplication::where('user_id', $fundraiser->id)->exists()) {
                FundraiserApplication::factory()->create(['user_id' => $fundraiser->id]);
            }
        }
    }
}
