<?php

namespace App\Services;

use App\Models\Reservation;
use DateTime;
use Illuminate\Validation\ValidationException;
use PhpParser\Node\Stmt\TryCatch;

class TestReservation
{


    static function testCanModify()
    {
        $tests = [
            // 測試案例：預約開始時間距離當前時間超過 48 小時
            [
                'expectstarttime' => (new DateTime('+50 hours'))->format('Y-m-d H:i:s'),
                'expectedResult' => true,
                'description' => '預約開始時間超過 48 小時，應該允許修改。',
            ],
            // 測試案例：預約開始時間距離當前時間不足 48 小時
            [
                'expectstarttime' => (new DateTime('+30 hours'))->format('Y-m-d H:i:s'),
                'expectedResult' => false,
                'description' => '預約開始時間不足 48 小時，不應該允許修改。',
            ],
            // 測試案例：預約開始時間為過去時間
            [
                'expectstarttime' => (new DateTime('-10 hours'))->format('Y-m-d H:i:s'),
                'expectedResult' => false,
                'description' => '預約開始時間已過，不應該允許修改。',
            ],
            // 測試案例：預約開始時間剛好 48 小時後
            [
                'expectstarttime' => (new DateTime('+48 hours'))->format('Y-m-d H:i:s'),
                'expectedResult' => false,
                'description' => '預約開始時間剛好 48 小時後，應該允許修改。expectstarttime: ',
            ],
            // 測試案例：預約開始時間為無效格式
            [
                'expectstarttime' => 'invalid-date',
                'expectedResult' => false,
                'description' => '預約開始時間為無效格式，應該回傳 false。',
            ],
        ];

        foreach ($tests as $index => $test) {
            $reservation = new Reservation();
            $reservation->expectstarttime = $test['expectstarttime'];

            $result = ReservationService::canModifyBeforeHours($reservation, 48);

            echo "Test Case #{$index} - {$test['description']} starttime: " . $test['expectstarttime'] . PHP_EOL;
            echo "Expected: " . ($test['expectedResult'] ? 'true' : 'false') . PHP_EOL;
            echo "Result: " . ($result ? 'true' : 'false') . PHP_EOL;
            echo $result === $test['expectedResult'] ? "✅ Passed" : "❌ Failed";
            echo PHP_EOL . str_repeat('-', 50) . PHP_EOL;
        }
    }

    static function testGetValidExpectTime()
    {
        $nextMonth = new DateTime('+1 month');
        $nextMonthYandM = $nextMonth->format('Y-m');
        $nextMonthFirstHoliday = (new DateTime('first saturday of ' . $nextMonthYandM))->format('Y-m-d');
        $nextMonthFirstFridayObj = new DateTime('first friday of ' . $nextMonthYandM);
        $nextMonthFirstFriday = $nextMonthFirstFridayObj->format('Y-m-d');
        $nextMonthFirstFridayNextDayObj = clone $nextMonthFirstFridayObj;
        $nextMonthFirstFridayNextDayObj->modify('+1 day');
        $nextMonthFirstFridayNextDay = $nextMonthFirstFridayNextDayObj->format('Y-m-d');

        $tests = [
            // 測試1: 合法的平日預約
            [
                'starttime' => "$nextMonthFirstFriday 09:00:00",
                'endtime' => "$nextMonthFirstFriday 10:00:00",
                'expected' => '時段有效。'
            ],
            // 測試2: 合法的假日預約
            [
                'starttime' => "$nextMonthFirstHoliday 08:30:00",
                'endtime' => "$nextMonthFirstHoliday 09:30:00",
                'expected' => '時段有效。'
            ],
            // 測試3: 非整點或30分鐘的開始時間
            [
                'starttime' => "$nextMonthFirstHoliday 08:15:00",
                'endtime' => "$nextMonthFirstHoliday 09:15:00",
                'expected' => '時段有效。'
            ],
            // 測試4: 預約時間少於30分鐘
            [
                'starttime' => "$nextMonthFirstHoliday 08:00:00",
                'endtime' => "$nextMonthFirstHoliday 08:20:00",
                'expected' => '結束時段 2025-04-05 08:20:00 必須是15分鐘的倍數。'
            ],
            // 測試5: 超過24小時的預約
            [
                'starttime' => "$nextMonthFirstFriday 08:00:00",
                'endtime' => "$nextMonthFirstFridayNextDay 09:00:00",
                'expected' => '預約時段必須介於30分鐘到24小時之間。'
            ],
            // 測試6: 平日時間超出可預約時段
            [
                'starttime' => "$nextMonthFirstFriday 07:30:00",
                'endtime' => "$nextMonthFirstFriday 08:30:00",
                'expected' => '平日預約時段必須介於 08:00 到 00:00 之間。'
            ],
            // 測試7: 假日時間超出可預約時段
            [
                'starttime' => "$nextMonthFirstHoliday 06:00:00",
                'endtime' => "$nextMonthFirstHoliday 07:30:00",
                'expected' => '假日預約時段必須介於 07:00 到 00:00 之間。'
            ],
            // 測試8: 後台預約則不論平日或假日時間都超出可預約時段
            [
                'starttime' => "$nextMonthFirstHoliday 06:00:00",
                'endtime' => "$nextMonthFirstHoliday 07:30:00",
                'requestfrom' => ReservationService::REQUEST_SOURCE_BACKEND,
                'expected' => '時段有效。'
            ],
        ];


        foreach ($tests as $index => $test) {

            try {

                if (isset($test['requestfrom'])) {
                    $result = ReservationService::validReservePeriod($test['starttime'], $test['endtime'], $test['requestfrom']);
                } else {

                    $result = ReservationService::validReservePeriod($test['starttime'], $test['endtime']);
                }
                $result = "時段有效。";
            } catch (ValidationException $th) {
                $result = $th->errors();
            }

            if (is_array($result)) {
                foreach ($result as $errors) {
                    foreach ($errors as $field => $value) {
                        echo "測試 " . ($index + 1) . ": " . (($value === $test['expected']) ? "通過" : "失敗") . PHP_EOL;
                        echo "  輸入: 開始時間={$test['starttime']}, 結束時間={$test['endtime']}" . PHP_EOL;
                        echo "  預期結果: {$test['expected']}" . PHP_EOL;
                        echo "  實際結果:{$field}  {$value}" . PHP_EOL;
                    }
                }
            } else {
                echo "測試 " . ($index + 1) . ": " . (($result === $test['expected']) ? "通過" : "失敗") . PHP_EOL;
                echo "  輸入: 開始時間={$test['starttime']}, 結束時間={$test['endtime']}" . PHP_EOL;
                echo "  預期結果: {$test['expected']}" . PHP_EOL;
                echo "  實際結果: {$result}" . PHP_EOL;
            }
        }
    }
}
