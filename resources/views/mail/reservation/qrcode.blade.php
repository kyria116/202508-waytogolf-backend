<x-mail::message>
# 預約單 {{ $reservation->serialno }} 付款成功，發球機 QRCode 通知

## 感謝您的預定
親愛的客戶 {{ $reservation->membername??'' }} 您好, 感謝您預約 {{ $store->name }}, 只需在預約時間掃描預約單明細的發球機 QRCode , 即可取球。
請確認以下預約單資訊,祝您有個美好的一天!

<x-mail::table>
	| 預約單編號 | <div style="text-align: left;">{{ $reservation->serialno }} |
	|----------------------|--------------------------------:|
	| 預約空間 | <div style="text-align: left;">{{ $store->name }}</div> |
	| 空間地址 | <div style="text-align: left;">{{ $store->address }}</div> |
	| 預約開始時間 | <div style="text-align: left;">{{ (new DateTime($reservation->expectstarttime))->format('Y-m-d H:i') }}</div> |
	| 預約結束時間 |<div style="text-align: left;">{{ (new DateTime($reservation->expectendtime))->format('Y-m-d H:i') }}</div>|
	| 聯絡人 | <div style="text-align: left;">{{ $reservation->membername??'' }}</div> |
	| 聯絡人信箱 | <div style="text-align: left;">{{ $reservation->memberemail??'' }}</div> |
	| 聯絡人手機 | <div style="text-align: left;">{{ $reservation->membercellphone }}</div> |
</x-mail::table>

<x-mail::panel>
	<ul style="list-style-type: none; padding-left: 0; margin: 0;">
		<li>- 提醒您請務必妥善保存此封郵件，發球機 QRCode 於預約單明細連結內。</li>
		<li>- 離開時請將物品歸位，並關閉冷氣、電燈等設備，留給下一位使用者舒適的環境。</li>
		<li>- 若欲取消預定，請務必在規定時間前，於訂單明細頁面完成線上取消。</li>
		<li>- 如有疑問或無法開啟連結，請致電客服人員客服電話。</li>
	</ul>
</x-mail::panel>


<x-mail::button :url="$url">
	預約單明細
</x-mail::button>

</x-mail::message>
