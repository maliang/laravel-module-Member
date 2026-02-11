<?php

return [
    'name' => 'Member',

    /*
    |--------------------------------------------------------------------------
    | 基础配置
    |--------------------------------------------------------------------------
    */
    'path' => env('MEMBER_PATH', '/member'),
    'guard' => 'member',
    'table' => 'members',
    'model' => \Modules\Member\Models\Member::class,

    /*
    |--------------------------------------------------------------------------
    | 注册设置
    |--------------------------------------------------------------------------
    */
    'registration' => env('MEMBER_REGISTRATION', true),

    /*
    |--------------------------------------------------------------------------
    | 验证方式
    |--------------------------------------------------------------------------
    */
    'verification' => [
        'email' => env('MEMBER_VERIFY_EMAIL', false),
        'phone' => env('MEMBER_VERIFY_PHONE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | 社会化登录
    |--------------------------------------------------------------------------
    */
    'socialite' => [
        'github' => [
            'enabled' => env('MEMBER_SOCIALITE_GITHUB', false),
            'client_id' => env('GITHUB_CLIENT_ID'),
            'client_secret' => env('GITHUB_CLIENT_SECRET'),
        ],
        'wechat' => [
            'enabled' => env('MEMBER_SOCIALITE_WECHAT', false),
            'client_id' => env('WECHAT_CLIENT_ID'),
            'client_secret' => env('WECHAT_CLIENT_SECRET'),
        ],
        'weibo' => [
            'enabled' => env('MEMBER_SOCIALITE_WEIBO', false),
            'client_id' => env('WEIBO_CLIENT_ID'),
            'client_secret' => env('WEIBO_CLIENT_SECRET'),
        ],
        'qq' => [
            'enabled' => env('MEMBER_SOCIALITE_QQ', false),
            'client_id' => env('QQ_CLIENT_ID'),
            'client_secret' => env('QQ_CLIENT_SECRET'),
        ],
    ],
];
