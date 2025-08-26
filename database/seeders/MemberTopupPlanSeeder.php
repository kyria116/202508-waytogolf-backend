<?php

namespace Database\Seeders;

use App\Models\FairwayType;
use App\Models\MemberTopupPlan;
use App\Models\MemberTopupPlanFairwayType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MemberTopupPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            ['商務會員', 0.8, 100000, ['練習球道', '娛樂球道', '商務球道'], '練習，娛樂，商務球道打8折 VIP包廂打9折'],
            ['娛樂會員', 0.8, 50000, ['練習球道', '娛樂球道'], '練習，娛樂球道打8折'],
            ['練習會員', 0.9, 20000, ['練習球道'], '練習球道打8折'],
        ];

        foreach ($plans as $plan) {
            $dbPlan = MemberTopupPlan::firstOrCreate(
                ['name' => $plan[0]],
                [
                    'discount' => $plan[1],
                    'amount' => $plan[2],
                    'description' => $plan[4]
                ]
            );

            foreach ($plan[3] as $fTypeName) {
                $fairwayType = FairwayType::where('name', $fTypeName)->first();

                MemberTopupPlanFairwayType::firstOrCreate([
                    'membertopupplan_id' => $dbPlan->id,
                    'fairwaytype_id' => $fairwayType->id
                ]);
            }
        }
    }
}
