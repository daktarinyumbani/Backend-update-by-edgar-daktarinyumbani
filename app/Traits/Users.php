<?php

namespace App\Traits;

use App\Models\User;
use App\Notifications\UserCreated;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

trait Users
{
    public function getOrCreateUser($userDetails, $notify = false)
{
    try {
        $otp = mt_rand(100000, 999999);

        $data = $userDetails;
        $data['otp'] = Hash::make($otp);
        $data['email'] = $userDetails['phone'] . '@' . env('APP_EMAIL_DOMAIN', 'daktarinyumbani.co.tz');

        if (array_key_exists('password', $userDetails) && !empty($userDetails['password'])) {
            $data['password'] = Hash::make($userDetails['password']);
        } else {
            $data['password'] = null;
        }

        $user = User::firstOrCreate(
            ['phone' => $userDetails['phone']],
            $data
        );

        if ($notify) {
            $user->notify(new UserCreated($user, $otp));
        }

        return $user;
    } catch (\Exception $exception) {
        Log::error($exception->getMessage());
        Log::error($exception->getTraceAsString());
        return null;
    }
}
}
