<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        

       $user = User::firstOrCreate(
            [
                'account'=>'waytogolf',
                'email'=>'admin@waytogolf',
                'name'=>'系統管理者'],[
                    'password'=>bcrypt('Wtg696969')
                ]
        );

        $user->email_verified_at = date("Y-m-d H:i:s");
        $user->update();
    }
}
