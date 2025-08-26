<?php

namespace App\Services\ECPay\Receipt;

class ReceiptErrorCode {

	/**
	 * 錯誤代碼：找不到發票
	 */
	const NOT_FIND_RECEIPT = 20006;
        
	/**
	 * 錯誤代碼： 開立發票失敗(取得發票字軌錯誤)
	 */
	const ERRORCODE_FAIL_ISSUE_GET_NUMBER_ERROR = 1500047;

	/**
	 * 錯誤代碼： 查無可使用字軌或發票號碼
	 */
	const ERRORCODE_NO_NUMBER = 5070350;

}