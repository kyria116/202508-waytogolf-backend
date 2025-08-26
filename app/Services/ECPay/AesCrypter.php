<?php 
namespace App\Services\ECPay;

/**
 * AES 加解密服務的類別。
 */
class AesCrypter {

	private $Key = '';
	private $IV = '';

	/**
	 * AES 加解密服務類別的建構式。
	 */
	function __construct($key, $iv) {
		$this->AesCrypter($key, $iv);
	}

	function get_random_str($length = 16) {
		$char_set = array_merge(range('a', 'z'), range('A', 'Z'), range('0', '9'));
		shuffle($char_set);
		return implode('', array_slice($char_set, 0, $length));
	}

	/**
	 * AES 加解密服務類別的實體。
	 */
	function AesCrypter($key, $iv) {
		$this->Key = $key;
		$this->IV = $iv;
	}

	/**
	 * 加密服務的方法。
	 */
	function Encrypt($data) {
//		$szBlockSize = mcrypt_get_block_size(MCRYPT_RIJNDAEL_128, MCRYPT_MODE_CBC);
//		// $data 填充字元，因為在AES-128-CBC算法中，会把要加密的字符串以每16个byte的长度进行分段，逐步计算，由此导致不足16byte的段则会进行填充
//		$szPad = $szBlockSize - (strlen($data) % $szBlockSize);
//		$szData = mcrypt_encrypt(MCRYPT_RIJNDAEL_128, $this->Key, $data . str_repeat(chr($szPad), $szPad), MCRYPT_MODE_CBC, $this->IV);
//		$szData = base64_encode($szData);
//		var_dump($szData);

		$szData = openssl_encrypt($data, 'AES-128-CBC', $this->Key, OPENSSL_RAW_DATA, $this->IV);
		$szData = base64_encode($szData);
		return $szData;
	}

	/**
	 * 解密服務的方法。
	 */
	function Decrypt($data) {
//		$szValue = base64_decode($data);
//		$szValue = mcrypt_decrypt(MCRYPT_RIJNDAEL_128, $this->Key, $szValue, MCRYPT_MODE_CBC, $this->IV);
//		$nLength = strlen($szValue);
//		$nPadding = ord($szValue[$nLength - 1]);
//		$szValue = substr($szValue, 0, $nLength - $nPadding);
//		$szValue = urldecode($szValue);
		
		$szValue = base64_decode($data);
		$szValue = openssl_decrypt($szValue, 'AES-128-CBC', $this->Key, OPENSSL_RAW_DATA, $this->IV);
		$szValue = urldecode($szValue);
		return $szValue;
	}

}