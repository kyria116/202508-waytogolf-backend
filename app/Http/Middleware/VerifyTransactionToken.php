<?php

namespace App\Http\Middleware;

use App\Models\Reservation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class VerifyTransactionToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('Authorization');

        if (!$token) {
            return response()->json(['message' => '需帶入交易授權碼'], 401);
        }

        $token = str_replace('Bearer ', '', $token);

        // 驗證 Token 是否正確
        $reservation = $request->route('reservation');
        
        $rawToken = $reservation->serialno.$reservation->id;
        if (!$reservation || !Hash::check($rawToken,  $token)) {
            return response()->json(['message' => '無效的交易授權碼'], 401);
        }

        return $next($request);
    }
}
