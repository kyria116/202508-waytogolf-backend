<?php

namespace Database\Seeders;

use App\Models\Floor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FloorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $floors = ['1F', '2F', 'VIP'];
        $floorIdWithName = [];
        foreach ($floors as $floor) {
            $dbFloor = Floor::firstOrCreate([
                Floor::FIELD_NAME => $floor
            ]);

            $floorIdWithName[$floor] = $dbFloor->id;
        }
    }
}
