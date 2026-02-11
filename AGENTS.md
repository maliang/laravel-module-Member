# Member 模块 - AI 代理开发指南

## 模块概述

**模块名称**：Member  
**别名**：member  
**类型**：Core 层模块  
**优先级**：10（核心基础模块）  
**描述**：会员模块，提供会员注册、登录、个人中心功能

### 核心职责

1. **用户认证**：注册、登录、登出、密码管理
2. **社会化登录**：微信、QQ、微博等第三方登录
3. **个人中心**：用户资料管理、头像上传
4. **扩展机制**：通过 `MemberExtension` 接口支持其他模块扩展会员中心
5. **邮箱/手机验证**：验证用户邮箱和手机号
6. **API 认证**：基于 Laravel Sanctum 的 Token 认证

### 设计理念

- **扩展性优先**：通过 `MemberExtension` 接口，其他模块可以无侵入地扩展会员中心功能
- **多认证方式**：支持用户名、邮箱、手机号登录，支持社会化登录
- **配置灵活**：用户表名、字段、认证方式均可配置
- **安全第一**：密码加密、Token 管理、权限控制

## 目录结构

```
Member/
├── app/
│   ├── Console/              # 命令行工具
│   ├── Contracts/            # 核心接口定义 ⭐
│   │   └── MemberExtension.php      # 会员中心扩展接口
│   ├── Http/
│   │   └── Controllers/      # API 控制器
│   │       ├── AuthController.php
│   │       ├── ProfileController.php
│   │       └── SocialController.php
│   ├── Models/               # 数据模型 ⭐
│   │   ├── Member.php               # 会员模型
│   │   └── MemberSocial.php         # 社会化登录绑定
│   ├── Providers/            # 服务提供者
│   │   ├── MemberServiceProvider.php
│   │   └── RouteServiceProvider.php
│   └── Services/             # 业务逻辑服务
│       ├── AuthService.php
│       ├── MemberCenterService.php
│       └── SocialLoginService.php
├── config/
│   └── member.php            # 配置文件
├── database/
│   └── migrations/           # 数据库迁移
├── routes/
│   ├── api.php              # API 路由
│   └── web.php              # Web 路由
└── module.json              # 模块元信息
```

## 数据模型关系

### 核心模型

#### Member（会员）

```php
// 字段
- id: 主键
- username: 用户名（唯一）
- email: 邮箱（唯一，可为空）
- phone: 手机号（唯一，可为空）
- password: 密码（加密）
- nickname: 昵称
- avatar: 头像URL
- status: 状态（1=启用，0=禁用）
- email_verified_at: 邮箱验证时间
- phone_verified_at: 手机验证时间
- remember_token: 记住我 Token
- created_at: 创建时间
- updated_at: 更新时间

// 关系
- socials(): HasMany MemberSocial（社会化登录绑定）

// 方法
- hasSocialBound($provider): 检查是否绑定了指定社交账号
- getSocialBind($provider): 获取社交账号绑定
- hasVerifiedEmail(): 邮箱是否已验证
- hasVerifiedPhone(): 手机是否已验证
- markEmailAsVerified(): 标记邮箱已验证
- markPhoneAsVerified(): 标记手机已验证

// Messageable 接口实现（用于实时消息）
- getMessageableId(): 获取消息接收者ID
- getMessageableType(): 获取消息接收者类型
- getMessageableName(): 获取显示名称
- getMessageableAvatar(): 获取头像
- getBroadcastIdentifier(): 获取广播标识
```

#### MemberSocial（社会化登录）

```php
// 字段
- id: 主键
- member_id: 会员ID
- provider: 提供商（wechat/qq/weibo/github等）
- provider_id: 提供商用户ID（openid/unionid）
- provider_data: 提供商返回的用户数据（JSON）
- created_at: 创建时间
- updated_at: 更新时间

// 关系
- member(): BelongsTo Member

// 索引
- unique(provider, provider_id): 同一提供商的用户ID唯一
```

### 数据流转

```
注册 → 创建 Member → 发送验证邮件 → 验证邮箱 → 激活账号
  ↓
登录 → 验证密码 → 创建 Session/Token → 访问受保护资源
  ↓
社会化登录 → 跳转第三方 → 回调 → 创建/绑定 MemberSocial → 登录
  ↓
个人中心 → 加载扩展（MemberExtension） → 显示菜单/小部件/统计
```

## 核心接口详解

### MemberExtension 接口

**用途**：其他模块实现此接口，可向会员中心添加功能

**关键方法**：

1. **getIdentifier()**：返回扩展唯一标识
   ```php
   public function getIdentifier(): string
   {
       return 'order'; // 模块标识
   }
   ```

2. **getSidebarMenus()**：返回侧边栏菜单项
   ```php
   public function getSidebarMenus(): array
   {
       return [
           [
               'label' => '我的订单',
               'url' => '/member/orders',
               'icon' => 'shopping-cart',
               'badge' => 3,        // 徽章数字（可选）
               'order' => 10,       // 排序（可选）
               'children' => [],    // 子菜单（可选）
           ],
       ];
   }
   ```

3. **getProfileWidgets()**：返回个人中心小部件
   ```php
   public function getProfileWidgets($member): array
   {
       return [
           [
               'title' => '订单统计',
               'view' => 'order::widgets.stats',  // Blade 视图
               'data' => ['pending' => 3],        // 传递给视图的数据
               'order' => 10,                     // 排序
           ],
       ];
   }
   ```

4. **getStatistics()**：返回统计数据
   ```php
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
   ```

**实现示例**：

```php
namespace Modules\Commerce\Extensions;

use Modules\Member\Contracts\MemberExtension;

class OrderMemberExtension implements MemberExtension
{
    public function getIdentifier(): string
    {
        return 'commerce.order';
    }
    
    public function getSidebarMenus(): array
    {
        return [
            [
                'label' => '我的订单',
                'url' => route('member.orders.index'),
                'icon' => 'shopping-cart',
                'badge' => $this->getPendingOrderCount(),
                'order' => 10,
            ],
        ];
    }
    
    public function getProfileWidgets($member): array
    {
        $stats = $this->getOrderStats($member);
        
        return [
            [
                'title' => '订单统计',
                'view' => 'commerce::member.widgets.order-stats',
                'data' => $stats,
                'order' => 10,
            ],
        ];
    }
    
    public function getStatistics($member): array
    {
        $orderCount = Order::where('user_id', $member->id)->count();
        
        return [
            [
                'label' => '订单数',
                'value' => $orderCount,
                'url' => route('member.orders.index'),
                'icon' => 'shopping-cart',
                'order' => 10,
            ],
        ];
    }
    
    private function getPendingOrderCount(): int
    {
        return Order::where('user_id', auth()->id())
            ->where('status', 'pending')
            ->count();
    }
    
    private function getOrderStats($member): array
    {
        return [
            'pending' => Order::where('user_id', $member->id)->where('status', 'pending')->count(),
            'paid' => Order::where('user_id', $member->id)->where('status', 'paid')->count(),
            'completed' => Order::where('user_id', $member->id)->where('status', 'completed')->count(),
        ];
    }
}
```

**注册扩展**：

```php
// 在模块的 ServiceProvider 中
use Modules\Member\Facades\MemberCenter;

public function boot()
{
    MemberCenter::registerExtension(new OrderMemberExtension());
}
```

## 核心服务

### AuthService

**职责**：用户认证相关逻辑

**关键方法**：
- `register($data)`：用户注册
- `login($credentials)`：用户登录
- `logout()`：用户登出
- `resetPassword($email)`：重置密码

### MemberCenterService

**职责**：会员中心数据聚合

**关键方法**：
- `getSidebarMenus($member)`：获取所有侧边栏菜单
- `getProfileWidgets($member)`：获取所有小部件
- `getStatistics($member)`：获取所有统计数据

### SocialLoginService

**职责**：社会化登录处理

**关键方法**：
- `redirect($provider)`：跳转到第三方登录
- `callback($provider)`：处理第三方登录回调
- `bind($member, $provider, $providerUser)`：绑定社交账号
- `unbind($member, $provider)`：解绑社交账号

## API 接口规范

### 认证相关

```
POST   /api/auth/register           用户注册
POST   /api/auth/login              用户登录
POST   /api/auth/logout             用户登出
POST   /api/auth/refresh            刷新 Token
POST   /api/auth/forgot-password    忘记密码
POST   /api/auth/reset-password     重置密码
```

### 个人中心

```
GET    /api/member/profile          获取个人资料
PUT    /api/member/profile          更新个人资料
POST   /api/member/avatar           上传头像
PUT    /api/member/password         修改密码
GET    /api/member/center           获取会员中心数据（菜单、小部件、统计）
```

### 社会化登录

```
GET    /api/auth/social/{provider}              跳转到第三方登录
GET    /api/auth/social/{provider}/callback     第三方登录回调
POST   /api/member/social/bind                  绑定社交账号
DELETE /api/member/social/{provider}            解绑社交账号
GET    /api/member/social                       获取已绑定的社交账号列表
```

## 开发规范

### 1. 实现 MemberExtension 接口

```php
// ✅ 正确：完整实现所有方法
class MyExtension implements MemberExtension
{
    public function getIdentifier(): string { return 'my_module'; }
    public function getSidebarMenus(): array { return []; }
    public function getProfileWidgets($member): array { return []; }
    public function getStatistics($member): array { return []; }
}

// ❌ 错误：缺少方法实现
class MyExtension implements MemberExtension
{
    public function getIdentifier(): string { return 'my_module'; }
    // 缺少其他方法
}
```

### 2. 密码处理

```php
// ✅ 正确：使用 bcrypt 或 Hash::make
$member->password = bcrypt($password);
// 或
$member->password = Hash::make($password);

// ❌ 错误：明文存储
$member->password = $password;
```

### 3. 用户查询

```php
// ✅ 正确：使用 member guard
$member = Auth::guard('member')->user();

// ❌ 错误：使用默认 guard（可能是 admin）
$user = Auth::user();
```

### 4. 社会化登录处理

```php
// ✅ 正确：处理账号合并场景
$social = MemberSocial::where('provider', $provider)
    ->where('provider_id', $providerUser->getId())
    ->first();

if ($social) {
    // 已绑定，直接登录
    Auth::guard('member')->login($social->member);
} else {
    // 未绑定，检查邮箱是否已存在
    $member = Member::where('email', $providerUser->getEmail())->first();
    if ($member) {
        // 邮箱已存在，绑定到现有账号
        MemberSocial::create([...]);
    } else {
        // 创建新账号
        $member = Member::create([...]);
        MemberSocial::create([...]);
    }
    Auth::guard('member')->login($member);
}

// ❌ 错误：不处理账号合并，导致同一用户有多个账号
```

## 依赖关系

### 被依赖模块

几乎所有模块都依赖 Member：
- **Commerce**：订单关联用户
- **Payment**：支付关联用户
- **Points**：积分账户关联用户
- **Review**：评价关联用户
- **Comment**：评论关联用户
- **Web3Wallet**：钱包关联用户
- **其他业务模块**

### 依赖模块

- **RealtimeMsg**（可选）：Member 实现了 `Messageable` 接口，用于实时消息

## 事件系统

### 触发的事件

```php
// 用户注册
Event::dispatch('member.registered', $member);

// 用户登录
Event::dispatch('member.login', $member);

// 用户登出
Event::dispatch('member.logout', $member);

// 邮箱验证
Event::dispatch('member.email.verified', $member);

// 手机验证
Event::dispatch('member.phone.verified', $member);

// 社交账号绑定
Event::dispatch('member.social.bound', [$member, $provider]);
```

### 监听事件

```php
// 在 ServiceProvider 中注册监听器
Event::listen('member.registered', function ($member) {
    // 发送欢迎邮件
    // 赠送新人积分
    // 创建默认钱包
});
```

## 测试要点

### 单元测试

1. **MemberExtension 接口实现**：测试所有方法返回值格式
2. **密码加密**：测试密码是否正确加密
3. **邮箱/手机验证**：测试验证逻辑
4. **社会化登录绑定**：测试绑定、解绑逻辑

### 集成测试

1. **注册流程**：从注册到邮箱验证
2. **登录流程**：用户名、邮箱、手机号登录
3. **社会化登录流程**：第三方登录、账号合并
4. **会员中心扩展**：测试扩展加载和数据聚合

### 安全测试

1. **密码强度**：测试密码复杂度要求
2. **登录限制**：测试暴力破解防护
3. **Token 安全**：测试 Token 过期、刷新
4. **权限控制**：测试用户只能访问自己的数据

## 常见问题

### Q1: 如何扩展会员中心？

实现 `MemberExtension` 接口，在 ServiceProvider 中注册。

### Q2: 如何自定义用户表名？

在 `config/member.php` 中配置 `table` 选项，Member 模型会自动使用。

### Q3: 如何处理社会化登录的账号合并？

检查邮箱是否已存在，如果存在则绑定到现有账号，否则创建新账号。

### Q4: 如何添加自定义字段？

1. 创建迁移添加字段
2. 在 Member 模型的 `$fillable` 中添加字段名
3. 更新 API 和表单验证规则

### Q5: 如何实现多租户？

在 Member 模型中添加 `tenant_id` 字段，查询时自动过滤。

## 性能优化建议

1. **会员中心数据缓存**：缓存菜单、小部件、统计数据
2. **社交账号查询**：为 `provider` 和 `provider_id` 添加联合索引
3. **用户查询**：为 `username`、`email`、`phone` 添加索引
4. **Token 清理**：定期清理过期的 API Token

## 安全注意事项

1. **密码安全**：使用 bcrypt 加密，强制密码复杂度
2. **登录限制**：防止暴力破解，添加验证码
3. **Token 管理**：设置合理的过期时间，支持 Token 撤销
4. **敏感操作**：修改密码、绑定手机等需要二次验证
5. **数据脱敏**：API 返回时隐藏敏感信息（手机号、邮箱部分隐藏）
6. **XSS 防护**：用户输入的昵称、简介等需要过滤
7. **CSRF 防护**：Web 表单使用 CSRF Token

## 扩展开发指南

### 添加新的社会化登录提供商

1. 在 `config/member.php` 中添加配置
2. 在 `SocialLoginService` 中添加处理逻辑
3. 添加对应的路由和控制器方法

### 添加会员等级系统

1. 创建 `MemberLevel` 模型
2. 在 Member 模型中添加 `level_id` 字段
3. 实现等级升级逻辑
4. 通过 `MemberExtension` 在会员中心显示等级信息

### 添加实名认证

1. 创建 `MemberVerification` 模型
2. 添加身份证号、真实姓名等字段
3. 实现认证审核流程
4. 在 Member 模型中添加 `is_verified` 字段

## 版本兼容性

- Laravel 10+
- PHP 8.1+
- MySQL 5.7+ / PostgreSQL 12+
- Laravel Sanctum 3.0+

## 相关文档

- [README.md](./README.md) - 用户使用文档
- [CLAUDE.md](./CLAUDE.md) - Claude 开发指令
- [MemberExtension 接口设计](./docs/member-extension.md)（如果存在）
- [社会化登录集成指南](./docs/social-login.md)（如果存在）
