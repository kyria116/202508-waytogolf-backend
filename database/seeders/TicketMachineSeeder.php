<?php

namespace Database\Seeders;

use App\Models\TicketMachine;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TicketMachineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $dispensers = [
            ['QRLock Test','41626E4D4945L16N18']
        ];

        foreach ($dispensers as $row) {
            TicketMachine::firstOrCreate([
                TicketMachine::FIELD_NAME =>$row[0],
                TicketMachine::FIELD_QRLOCK_QRID =>$row[1]
            ]);
        }
        
    }
}
