<?php

namespace App\Services;

use App\Models\Store;
use DateInterval;
use DatePeriod;
use DateTime;

class DatePeriodService
{

	/**
	 * 判斷期間是否被使用
	 * @param DateTime $currDateStart 現有資料- 開始時間1
	 * @param DateTime $currDateEnd 現有資料-結束時間1
	 * @param DateTime $newDateStart  新資料-開始時間2
	 * @param DateTime $newDateEnd 新資料-結束時間2
	 * @return boolean
	 */
	public static function isOverlappingPeriod(\DateTime $currDateStart, \DateTime $currDateEnd, \DateTime $newDateStart, \DateTime $newDateEnd)
	{

		$orgStartTime = $currDateStart->getTimestamp();
		$orgEndTime = $currDateEnd->getTimestamp();
		$targetStartTime = $newDateStart->getTimestamp();
		$targetEndTime = $newDateEnd->getTimestamp();

		if ($targetStartTime < $orgStartTime) {
			// Ts < Os  && Te > Os
			if ($targetEndTime > $orgStartTime) {
				return true;
			} else {
				return false;
			}
		} else {
			// Ts>=Os && Ts <= Oe 
			if ($targetStartTime < $orgEndTime) {
				return true;
			}

			return false;
		}
	}

	/**
	 * 取得全天的日期範圍 (日曆使用，以利列當天的所有規則)
	 *
	 * @param string $starttime
	 * @param string $endtime
	 * @param DateInterval|null $interval
	 * @return DatePeriod
	 */
	public static function getFullDatePeriod($starttime, $endtime, DateInterval $interval = null)
	{
		$begin = new DateTime($starttime);

		$end = new DateTime($endtime);

		return self::getFullDatePeriodByDateTime($begin, $end, $interval);
	}

	public static function getFullDatePeriodByDateTime(DateTime $begin, DateTime $end, DateInterval $interval = null)
	{

		// $begin->setTime(0, 0, 0); not used 因為若是查詢預約，則需要自行帶入時段的，所以不需要預設起始結束預設時間 
		// $end->setTime(23, 59, 59);

		// 增加 1 秒讓結束時間變成包容性，避免像 2024-11-29 14:00 - 2024-11-29 15:00 ，卻找不出 14:30 的時段，因為 DatePeriod 不包含結束點，且步進間隔不會產生中間的 14:30

		$end->modify('+1 second');

		if (!$interval) {
			$store = Store::find(Store::DEFAULT_STORE_ID);
			
			$intervalHours = $store->rentintervalhours ? ($store->rentintervalhours) * 1 : 0.25;
			$intervalMinutes = $intervalHours * 60;
			$interval = new DateInterval('PT' . $intervalMinutes . 'M');
			// var_dump('intervalMinutes: '.$intervalMinutes);
		}

		$interval = $interval ?? new DateInterval('P1D');
		$daterange = new DatePeriod($begin, $interval, $end);

		return $daterange;
	}

	/**
	 * 取得日期範圍 (計算價格可用的規則使用)
	 *
	 * @param string $starttime
	 * @param string $endtime
	 * @param DateInterval|null $interval
	 * @return DateTime[]
	 */
	public static function getDateRange($starttime, $endtime, DateInterval $interval = null)
	{
		$begin = new DateTime($starttime);

		$end = new DateTime($endtime);

		// $daterange = self::getFullDatePeriod($starttime, $endtime, $interval);
		// $response = [];
		// foreach ($daterange as $date) {
		// 	$response[] = $date;
		// }

		// if (!empty($response)) {
		// 	$response[0] = new DateTime($starttime);
		// 	$response[count($response) - 1] = new DateTime($endtime);
		// }
		return self::getDateRangeByDateTime($begin, $end, $interval);
	}

	
	/**
	 * 取得日期範圍 (計算價格可用的規則使用)
	 *
	 * @param DateTime $starttime
	 * @param DateTime $endtime
	 * @param DateInterval|null $interval
	 * @return DateTime[]
	 */
	public static function getDateRangeByDateTime(DateTime $starttime, DateTime $endtime, DateInterval $interval = null)
	{
		$begin = clone $starttime;
		$end = clone $endtime;
		$daterange = self::getFullDatePeriodByDateTime($begin, $end, $interval);
		$response = [];
		foreach ($daterange as $date) {
			$response[] = $date;
		}

		if (!empty($response)) {
			$response[0] = $begin;
			$response[count($response) - 1] = $end;
		}
		return $response;
	}

	/**
	 * 計算時數
	 * @param DateTime $starttimeObj
	 * @param DateTime $endtimeObj
	 * @param bool $minHours 最小時數
	 * @return float
	 */
	public static function getHours($starttimeObj, $endtimeObj, $minHours =0)
	{
		$seconds = $endtimeObj->getTimestamp() - $starttimeObj->getTimestamp();
		$hours = $seconds / 60 / 60;
		if ($hours < $minHours) {
			$hours = $minHours;
		}

		return round($hours, 2);
	}
}
