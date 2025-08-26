<?php

namespace Database\Seeders;

use App\Models\Member;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 新增會員
        $members = [
            ['林明明',  '0928196570', 'shirley.lin@skymirror.com'],
            ['林明二', '0928196570', 'shirley.lin+2@skymirror.com'],
        ];

        // 先測 api 確定沒問題再用這個
        foreach ($members as $row) {
            Member::firstOrCreate([
                'name' => $row[0],
            ], [
                'name' => $row[0],
                'cellphone' => $row[1],
                'email' => $row[2]
            ]);

            // 儲值 'DD111', 'DD112'
        }

    }
}
