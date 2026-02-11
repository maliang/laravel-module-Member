<?php

use Illuminate\Support\Facades\Route;
use Modules\Member\Http\Controllers\Admin\MemberController;

/*
|--------------------------------------------------------------------------
| 后台管理 API 路由
|--------------------------------------------------------------------------
*/
Route::prefix('api/admin/member')->middleware(['auth:admin', \Lartrix\Middleware\Authenticate::class])->group(function () {
    Route::resource('members', MemberController::class)->parameters(['members' => 'id'])->except(['create', 'edit']);
});
