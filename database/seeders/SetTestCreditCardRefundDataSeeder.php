<?php

namespace Database\Seeders;

use App\Models\FairwayType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SetTestCreditCardRefundDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $fairwayTypes = FairwayType::all();

        foreach ($fairwayTypes as $type) {
            $type->price = 1;
            $type->perpersonfee = 1;
            $type->update();
        }
    }
}
