# Member 模块

## 模块简介

Member 是会员认证模块，提供用户注册、登录、个人中心、社会化登录等基础会员功能。作为 Core 层模块（priority=10），为整个系统提供统一的用户认证和会员管理能力。

### 核心特性

- **用户认证**：注册、登录、登出、密码重置
- **社会化登录**：支持微信、QQ、微博等第三方登录
- **个人中心**：用户资料管理、头像上传
- **扩展机制**：通过 `MemberExtension` 接口，其他模块可扩展会员中心功能
- **邮箱/手机验证**：支持邮箱和手机号验证
- **API Token**：基于 Laravel Sanctum 的 API 认证

## 安装

模块已内置在系统中，无需单独安装。如需启用：

```bash
php artisan module:enable Member
```

运行数据库迁移：

```bash
php artisan module:migrate Member
```

## 配置

配置文件位于 `config/member.php`（如果存在）。

### 主要配置项

```php
return [
    // 用户表名（可自定义）
    'table' => 'members',
    
    // 注册配置
    'register' => [
        'enabled' => true,
        'require_email_verification' => false,
        'require_phone_verification' => false,
    ],
    
    // 社会化登录配置
    'social' => [
        'wechat' => [
            'enabled' => true,
            'app_id' => env('WECHAT_APP_ID'),
            'app_secret' => env('WECHAT_APP_SECRET'),
        ],
    ],
];
```

## 核心接口

### MemberExtension 接口

其他模块可以实现此接口，向会员中心添加功能：

```php
use Modules\Member\Contracts\MemberExtension;

class OrderExtension implements MemberExtension
{
    public function getIdentifier(): string
    {
        return 'order';
    }
    
    /**
     * 添加侧边栏菜单
     */
    public function getSidebarMenus(): array
    {
        return [
            [
                'label' => '我的订单',
                'url' => '/member/orders',
                'icon' => 'shopping-cart',
                'badge' => 3, // 待处理订单数
                'order' => 10,
            ],
        ];
    }
    
    /**
     * 添加个人中心小部件
     */
    public function getProfileWidgets($member): array
    {
        return [
            [
                'title' => '订单统计',
                'view' => 'order::widgets.stats',
                'data' => [
                    'pending' => 3,
                    'completed' => 25,
                ],
                'order' => 10,
            ],
        ];
    }
    
    /**
     * 添加统计数据
     */
    public function getStatistics($member): array
    {
        return [
            [
                'label' => '订单数',
                'value' => 28,
                'url' => '/member/orders',
                'icon' => 'shopping-cart',
                'order' => 10,
            ],
        ];
    }
}
```

## 使用示例

### 用户注册

```php
use Modules\Member\Models\Member;

$member = Member::create([
    'username' => 'john_doe',
    'email' => 'john@example.com',
    'password' => bcrypt('password123'),
    'nickname' => 'John',
]);

// 标记邮箱已验证
$member->markEmailAsVerified();
```

### 用户登录

```php
use Illuminate\Support\Facades\Auth;

// Web 登录
if (Auth::guard('member')->attempt(['email' => $email, 'password' => $password])) {
    $member = Auth::guard('member')->user();
    // 登录成功
}

// API Token 登录
$member = Member::where('email', $email)->first();
if ($member && Hash::check($password, $member->password)) {
    $token = $member->createToken('api-token')->plainTextToken;
    return response()->json(['token' => $token]);
}
```

### 社会化登录

```php
use Modules\Member\Models\MemberSocial;

// 绑定社会化账号
MemberSocial::create([
    'member_id' => $member->id,
    'provider' => 'wechat',
    'provider_id' => $wechatOpenId,
    'provider_data' => json_encode($wechatUserInfo),
]);

// 检查是否已绑定
if ($member->hasSocialBound('wechat')) {
    $social = $member->getSocialBind('wechat');
}

// 通过社会化账号查找用户
$social = MemberSocial::where('provider', 'wechat')
    ->where('provider_id', $openId)
    ->first();
    
if ($social) {
    $member = $social->member;
}
```

### 注册会员中心扩展

```php
// 在 ServiceProvider 中注册
use Modules\Member\Facades\MemberCenter;

public function boot()
{
    MemberCenter::registerExtension(new OrderExtension());
    MemberCenter::registerExtension(new PointsExtension());
}
```

### 获取会员中心数据

```php
use Modules\Member\Facades\MemberCenter;

$member = Auth::guard('member')->user();

// 获取所有侧边栏菜单
$menus = MemberCenter::getSidebarMenus($member);

// 获取所有小部件
$widgets = MemberCenter::getProfileWidgets($member);

// 获取所有统计数据
$statistics = MemberCenter::getStatistics($member);
```

## 数据模型

### Member（会员）

- `username`：用户名（唯一）
- `email`：邮箱（唯一）
- `phone`：手机号（唯一）
- `password`：密码（加密）
- `nickname`：昵称
- `avatar`：头像
- `status`：状态（启用/禁用）
- `email_verified_at`：邮箱验证时间
- `phone_verified_at`：手机验证时间

**关系**：
- `socials()`：社会化登录绑定

**方法**：
- `hasSocialBound($provider)`：检查是否绑定了指定社交账号
- `getSocialBind($provider)`：获取社交账号绑定
- `hasVerifiedEmail()`：邮箱是否已验证
- `hasVerifiedPhone()`：手机是否已验证
- `markEmailAsVerified()`：标记邮箱已验证
- `markPhoneAsVerified()`：标记手机已验证

### MemberSocial（社会化登录）

- `member_id`：会员ID
- `provider`：提供商（wechat/qq/weibo）
- `provider_id`：提供商用户ID（openid/unionid）
- `provider_data`：提供商返回的用户数据（JSON）

**关系**：
- `member()`：所属会员

## API 列表

### 认证相关

- `POST /api/auth/register` - 用户注册
- `POST /api/auth/login` - 用户登录
- `POST /api/auth/logout` - 用户登出
- `POST /api/auth/refresh` - 刷新 Token
- `POST /api/auth/forgot-password` - 忘记密码
- `POST /api/auth/reset-password` - 重置密码

### 个人中心

- `GET /api/member/profile` - 获取个人资料
- `PUT /api/member/profile` - 更新个人资料
- `POST /api/member/avatar` - 上传头像
- `PUT /api/member/password` - 修改密码

### 社会化登录

- `GET /api/auth/social/{provider}` - 跳转到第三方登录
- `GET /api/auth/social/{provider}/callback` - 第三方登录回调
- `POST /api/member/social/bind` - 绑定社交账号
- `DELETE /api/member/social/{provider}` - 解绑社交账号

### 邮箱/手机验证

- `POST /api/member/email/verify` - 发送邮箱验证邮件
- `GET /api/member/email/verify/{token}` - 验证邮箱
- `POST /api/member/phone/verify` - 发送手机验证码
- `POST /api/member/phone/verify/confirm` - 确认手机验证码

## 依赖关系

### 被依赖

几乎所有模块都依赖 Member 模块：
- **Commerce**：订单关联用户
- **Payment**：支付关联用户
- **Points**：积分账户关联用户
- **Review**：评价关联用户
- **Comment**：评论关联用户
- **其他业务模块**

### 依赖

- 无强依赖（Core 层基础模块）

## 扩展点

### 1. 扩展会员中心

实现 `MemberExtension` 接口，添加侧边栏菜单、小部件、统计数据。

### 2. 自定义用户表

```php
// config/member.php
'table' => 'users', // 使用自定义表名

// Member 模型会自动使用配置的表名
```

### 3. 添加自定义字段

```php
// 创建迁移添加字段
Schema::table('members', function (Blueprint $table) {
    $table->string('company')->nullable();
    $table->string('position')->nullable();
});

// 在 Member 模型中添加到 $fillable
protected $fillable = [
    // ...
    'company',
    'position',
];
```

### 4. 自定义认证逻辑

```php
// 在 ServiceProvider 中
Auth::provider('custom-member', function ($app, array $config) {
    return new CustomMemberUserProvider($app['hash'], Member::class);
});
```

## 注意事项

1. **密码安全**：密码必须使用 `bcrypt()` 或 `Hash::make()` 加密
2. **用户唯一性**：username、email、phone 必须唯一
3. **Guard 配置**：使用 `Auth::guard('member')` 而不是默认的 `Auth`
4. **API 认证**：使用 Laravel Sanctum 的 Token 认证
5. **社会化登录**：需要配置对应的 App ID 和 Secret

## 开发建议

1. 实现 `MemberExtension` 接口时，注意 `order` 字段控制显示顺序
2. 扩展会员中心功能时，保持界面风格一致
3. 添加敏感操作时，需要验证用户身份（如修改密码、绑定手机）
4. 社会化登录需要处理账号合并场景（已有邮箱账号，再用微信登录）

## 安全建议

1. **密码策略**：强制密码复杂度要求
2. **登录限制**：防止暴力破解，添加登录失败次数限制
3. **Token 管理**：定期清理过期 Token
4. **敏感操作**：修改密码、绑定手机等操作需要二次验证
5. **数据脱敏**：API 返回用户数据时，隐藏敏感信息

## 许可证

本模块遵循项目整体许可证。
