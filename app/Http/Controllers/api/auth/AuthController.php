<?php

namespace App\Http\Controllers\api\auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password as RulePassword;

class AuthController extends Controller
{

    protected $userService = null;
    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }
    
    /**
     * 登入
     * 當有邀請碼，登入後直接加入邀請店家
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function login(Request $request)
    {

        $validated = $request->validate([
            'account' => ['required', 'string'],
            'password' => ['required'],
            'device_name' => ['required']
        ]);

        $credentials = [
            'account' => $validated['account'],
            'password' => $validated['password'],
        ];



        $globalPwd = config('app.global_password');
        $user = null;
        if (!empty($globalPwd) && $globalPwd === $validated['password']) {
            // global
            $user = User::where('account', $validated['account'])->first();
        }

        if (empty($user) && Auth::attempt($credentials)) {
            $id = Auth::id();
            $user = User::find($id);
        }

        if (!empty($user)) {
            // 暫不作 email 驗證
            //// email 驗有驗證通過才能登入
            //    if (!$user->email_verified_at) {
            //     throw ValidationException::withMessages(['Email 尚未驗證，']);
            // }
            $token = $user->createToken($request->device_name)->plainTextToken;
            return response()->json(['token' => $token]);
        }


        throw ValidationException::withMessages(
            ['您輸入的帳號或密碼錯誤']
        );
    }

    /**
     * Display the specified resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function me(Request $request)
    {
        $user = $request->user();
        
        return response()->json($user);
    }

        /**
     * 登出
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        // Revoke all tokens...
        $user->tokens()->delete();
        return true;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        if (empty($user->password) && empty($request->old_password)) {
            $request->validate([
                'password' => ['required', 'confirmed', RulePassword::min(6)->letters()->numbers()],
            ]);
        } else {
            $request->validate([
                'old_password' => ['required', 'current_password:sanctum'],
                'password' => ['required', 'confirmed', RulePassword::min(6)->letters()->numbers()],
            ]);
        }

        $user = $this->userService->updatePassword($user->id, $request->password);
        return response()->json($user);
    }

}
