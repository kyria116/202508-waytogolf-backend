<?php

namespace App\Services;

use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Builder;

class UserService
{

    const ROLETYPE_ADMIN = "admin";
    const ROLETYPE_RENTER = "renter";

    function add(array $userInfo)
    {
        $userInfo['password'] = bcrypt($userInfo['password']);

        $user = new User($userInfo);
        $user->save();
        return $user->refresh();
    }

    function update(User $user, array $updateInfo)
    {

        // 沒有修改密碼不需要更新密碼欄位
        if (isset($updateInfo['password'])) {
            if (empty($updateInfo['password'])) {
                unset($updateInfo['password']);
            } else {
                $updateInfo['password'] = bcrypt($updateInfo['password']);
            }
        }

        $user->update($updateInfo);
        return $user->refresh();
    }

    function updatePassword($id, $password)
    {
        $user = User::findOrfail($id);

        $user->password = bcrypt($password);
        $user->update();

        return $user->refresh();
    }

    function resetPassword($id, $password)
    {
        // 移除 忘記密碼的 token
        $user = $this->updatePassword($id, $password);

        return $user->refresh();
    }

    function delete(User $user)
    {

        if($user->id==1){
            throw new Exception("不可刪除預設管理者");
        }

        return $user->delete();
    }

    function getUsers($conditon = null, $count = 10)
    {
        $users = User::where(function (Builder $query) use ($conditon) {
            // 姓名
            if (isset($conditon['name'])) {
                $query->ofNameLike($conditon['name']);
            }

            // 手機
            if (isset($conditon['cellphone'])) {
                $query->ofCellphoneLike($conditon['cellphone']);
            }

            // 帳號
            if (isset($conditon['account'])) {
                $query->ofAccountLike($conditon['account']);
            }
        })->paginate($count);
        return $users;
    }

    /**
     * 修改使用者-重發驗證新 Email 的信件
     *
     * @param User $user
     * @return bool
     */
    function resendPendingEmailVerificationMail(User $user)
    {
        $send = false;
        if ($user->getPendingEmail()) {
            $user->resendPendingEmailVerificationMail();
            $send = true;
        }
        return $send;
    }
}
