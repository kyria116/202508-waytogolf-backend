<?php

namespace Database\Seeders;

use App\Models\Fairway;
use App\Models\FairwayType;
use App\Models\Floor;
use App\Services\FairwayTypePhotoService;
use App\Services\FairwayTypeService;
use App\Services\ImageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File as FacadeFile;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

class FairwaySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $types = [
            ['練習球道', '球道費用 : $300/時 (120顆球)', '清浦高爾夫 WAYtoGoLF', 300, 1, 3, 100, 4,1, '練習.jpg'],
            ['娛樂球道', '球道費用 : $400/時 (120顆球)', '清浦高爾夫 WAYtoGoLF', 400, 1, 6, 100, 4,1, '娛樂.jpg'],
            ['商務球道', '球道費用 : $500/時 無限暢打 ', '清浦高爾夫 WAYtoGoLF', 500, 1, 6, 100, 4,1, '商務.jpg'],
            ['VIP 包廂內洽', '預約only ', '清浦高爾夫 WAYtoGoLF', 50, 0, 2, 100, 4,1, 'vip.jpg']
        ];


        foreach ($types as $type) {
            $ftype= FairwayType::firstOrCreate([
                'name' => $type[0]
            ], [
                FairwayType::FIELD_DESCRIPTION => $type[1],
                FairwayType::FIELD_USAGEPOLICY => $type[2],
                FairwayType::FIELD_PRICE => $type[3],
                FairwayType::FIELD_ONLINERESERVEENABLED=> $type[4],
                FairwayType::FIELD_SUGGESTEDPEOPLE => $type[5],
                FairwayType::FIELD_PERPERSONFEE => $type[6],
                FairwayType::FIELD_GIFTEDBALLS => $type[7],
                FairwayType::FIELD_FREEPERPERSONFEENUMBEROFPEOPLE=>$type[8]

            ]);
            $sourcePath = public_path('assets/images/default_fairwaytypes');
            $file = new File($sourcePath . '/' . $type[9]);
            $fairwayTypePhotoService = new FairwayTypePhotoService((new ImageService()));
            $fairwayTypePhotoService->store($ftype,$file);

        }

        $floors = ['1F', '2F', 'VIP'];
        $floorIdWithName = [];
        foreach ($floors as $floor) {
            $dbFloor = Floor::firstOrCreate([
                Floor::FIELD_NAME => $floor
            ]);

            $floorIdWithName[$floor] = $dbFloor->id;
        }

        $fairways =
            [
                ['練習球道', ['1-18', '23-36', '61-64']],
                ['娛樂球道', ['37-50', '55-60']],
                ['商務球道', ['19-22', '51-54']],
                ['VIP 包廂內洽', ['65-72']],
            ];


        foreach ($fairways as $fairway) {
            list($type, $numbers) = $fairway;

            $type = FairwayType::where('name', $type)->first();
            foreach ($numbers as $num) {
                $parts = explode('-', $num);

                $start = (int)$parts[0]; // 65
                $end = (int)$parts[1];   // 72

                for ($i = $start; $i <= $end; $i++) {


                    if ($i <= 32) {
                        $floor = $floorIdWithName['1F'];
                    } else if ($i <= 64) {
                        $floor = $floorIdWithName['2F'];
                    } else if ($i > 65) {
                        $floor = $floorIdWithName['VIP'];
                    }

                    Fairway::firstOrCreate([
                        'fairwaytype_id' => $type->id,
                        'number' => $i,
                        'floor_id' => $floor
                    ]);
                }
            }
        }
    }
}
