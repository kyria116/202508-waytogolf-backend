<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ValidateRouteMemberId
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        
        $topup = $request->route('topup');
        $member = $request->route('member');

        if (empty($member)) {
            throw ValidationException::withMessages(["找不到會員資料"]);
        }

        if (!empty($topup)) {
            if ($member->id != $topup->member_id) {
                throw ValidationException::withMessages(["會員身分不符"]);
            }
        }
        return $next($request);
    }
}
