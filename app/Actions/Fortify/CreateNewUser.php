<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Events\BeforeUserRegister;
use App\Models\Station;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        // 获取当前分站（由 TenantMiddleware 注入）
        $station = app()->bound(Station::class)
            ? app(Station::class)
            : Station::find(1);

        // 触发 BeforeUserRegister Hook（插件可拦截）
        $event = new BeforeUserRegister($station, $input);
        Event::dispatch($event);

        // 从 Session 读取推广者 ID（由推广链接中间件写入）
        $referrerId = session('referrer_id');

        $user = User::create([
            'name'           => $input['name'],
            'email'          => $input['email'],
            'password'       => $input['password'],
            'station_id'     => $station->id,
            'balance'        => '0.00',
            'frozen_balance' => '0.00',
            'referrer_id'    => $referrerId ?: null,
            'is_banned'      => false,
            'is_super_admin' => false,
        ]);

        // 注册成功后清除推广 Session
        if ($referrerId) {
            session()->forget('referrer_id');
        }

        return $user;
    }
}
