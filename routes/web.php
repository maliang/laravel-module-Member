<?php

use Illuminate\Support\Facades\Route;
use Modules\Member\Http\Controllers\AuthController;
use Modules\Member\Http\Controllers\ProfileController;
use Modules\Member\Http\Controllers\SocialiteController;
use Modules\Member\Http\Controllers\VerifyController;
use Modules\Member\Http\Middleware\MemberAuthenticate;

$path = config('member.path', '/member');

Route::prefix($path)->group(function () {
    // 游客路由
    Route::middleware('guest:member')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('member.login');
        Route::post('login', [AuthController::class, 'login']);
        Route::get('register', [AuthController::class, 'showRegister'])->name('member.register');
        Route::post('register', [AuthController::class, 'register']);
    });

    // 社会化登录（无需登录）
    Route::get('auth/{provider}', [SocialiteController::class, 'redirect'])->name('member.socialite.redirect');
    Route::get('auth/{provider}/callback', [SocialiteController::class, 'callback'])->name('member.socialite.callback');

    // 验证码（无需登录）
    Route::post('verify/email/send', [VerifyController::class, 'sendEmailCode']);
    Route::post('verify/phone/send', [VerifyController::class, 'sendPhoneCode']);
    Route::post('verify/email', [VerifyController::class, 'verifyEmail']);
    Route::post('verify/phone', [VerifyController::class, 'verifyPhone']);

    // 需要登录的路由
    Route::middleware(MemberAuthenticate::class)->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('member.logout');

        // 个人中心
        Route::get('/', [ProfileController::class, 'index'])->name('member.profile');
        Route::get('profile', [ProfileController::class, 'edit'])->name('member.profile.edit');
        Route::post('profile', [ProfileController::class, 'update']);
        Route::get('password', [ProfileController::class, 'showPassword'])->name('member.password');
        Route::post('password', [ProfileController::class, 'updatePassword']);

        // 解绑社会化登录
        Route::delete('auth/{provider}', [SocialiteController::class, 'unbind'])->name('member.socialite.unbind');
    });
});
