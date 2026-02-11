# Member 模块 - Claude 开发指令

## 工作流偏好

### 开发新功能

1. **先读后写**：
   - 阅读 `AGENTS.md` 了解模块架构
   - 阅读 `MemberExtension` 接口定义
   - 阅读 Member 和 MemberSocial 模型
   - 再开始编写代码

2. **扩展优先**：
   - 需要向会员中心添加功能时，优先考虑实现 `MemberExtension` 接口
   - 不要直接修改 Member 模块的代码

3. **安全第一**：
   - 涉及密码、Token、敏感信息的操作，必须严格遵守安全规范
   - 所有用户输入必须验证和过滤

4. **测试驱动**：
   - 认证相关功能必须有完整的测试覆盖
   - 测试各种边界情况（密码错误、Token 过期等）

### 修改现有代码

1. **影响分析**：
   - Member 模型被几乎所有模块依赖，修改需谨慎
   - 使用 LSP 工具查找所有引用
   - 评估对其他模块的影响

2. **向后兼容**：
   - 不要修改 `MemberExtension` 接口签名
   - 不要删除 Member 模型的公共方法
   - 添加新字段时使用可空字段或提供默认值

3. **数据迁移**：
   - 修改用户表结构时，必须提供迁移脚本
   - 考虑数据兼容性和回滚方案

### 调试问题

1. **认证问题**：
   - 检查使用的 Guard 是否正确（`member` 而非默认）
   - 检查密码是否正确加密
   - 检查 Token 是否过期

2. **社会化登录问题**：
   - 检查配置是否正确（App ID、Secret）
   - 检查回调 URL 是否正确
   - 检查账号合并逻辑

3. **扩展加载问题**：
   - 检查扩展是否正确注册
   - 检查扩展方法返回值格式

## 特定约束

### 必须遵守

1. **密码处理**：
   - ✅ 使用 `bcrypt()` 或 `Hash::make()` 加密密码
   - ❌ 禁止明文存储密码

2. **Guard 使用**：
   - ✅ 使用 `Auth::guard('member')` 获取当前用户
   - ❌ 禁止使用默认 `Auth::user()`（可能是 admin）

3. **用户唯一性**：
   - ✅ username、email、phone 必须唯一
   - ❌ 禁止创建重复的用户名或邮箱

4. **敏感信息**：
   - ✅ API 返回时隐藏 password、remember_token
   - ❌ 禁止在日志中记录密码、Token

5. **扩展接口**：
   - ✅ 实现 `MemberExtension` 时必须实现所有方法
   - ❌ 禁止返回 null 或抛出异常

### 禁止操作

1. **不要自动提交代码**：
   - 完成功能后，等待用户确认再提交
   - 提交前运行测试确保通过

2. **不要修改核心接口**：
   - `MemberExtension` 接口已被多个模块使用
   - 如需修改，必须先与用户讨论

3. **不要删除用户数据**：
   - 用户删除应使用软删除
   - 不要物理删除用户记录

4. **不要绕过认证**：
   - 不要跳过密码验证
   - 不要跳过权限检查

## 代码风格

### 命名规范

```php
// ✅ 正确
class MemberExtension { }
class AuthService { }
public function getSidebarMenus(): array { }
$member = Auth::guard('member')->user();

// ❌ 错误
class member_extension { }
class authService { }
public function get_sidebar_menus() { }
$user = Auth::user();
```

### 类型声明

```php
// ✅ 正确：严格类型声明
public function getIdentifier(): string
{
    return 'my_module';
}

public function getSidebarMenus(): array
{
    return [];
}

// ❌ 错误：缺少类型声明
public function getIdentifier()
{
    return 'my_module';
}
```

### 密码处理

```php
// ✅ 正确
$member->password = bcrypt($request->password);
// 或
$member->password = Hash::make($request->password);

// 验证密码
if (Hash::check($request->password, $member->password)) {
    // 密码正确
}

// ❌ 错误
$member->password = $request->password;
if ($request->password === $member->password) {
    // 永远不会匹配
}
```

### 用户查询

```php
// ✅ 正确
$member = Auth::guard('member')->user();
$member = Member::where('email', $email)->first();

// ❌ 错误
$user = Auth::user(); // 可能是 admin guard
$user = User::where('email', $email)->first(); // 错误的模型
```

## 常用命令

### 开发命令

```bash
# 启用模块
php artisan module:enable Member

# 运行迁移
php artisan module:migrate Member

# 运行测试
php artisan test --filter Member

# 创建测试用户
php artisan tinker
>>> Modules\Member\Models\Member::factory()->create()
```

### 调试命令

```bash
# 查看用户信息
php artisan tinker
>>> $member = Modules\Member\Models\Member::find(1)
>>> $member->email
>>> $member->hasVerifiedEmail()

# 查看社交账号绑定
>>> $member->socials
>>> $member->hasSocialBound('wechat')

# 测试密码
>>> Hash::check('password', $member->password)

# 创建 API Token
>>> $token = $member->createToken('test-token')
>>> $token->plainTextToken
```

### 清理命令

```bash
# 清理过期 Token
php artisan sanctum:prune-expired

# 清理未验证的用户（自定义命令）
php artisan member:clean-unverified
```

## 测试策略

### 单元测试

```php
// 测试密码加密
public function test_password_is_encrypted()
{
    $member = Member::factory()->create(['password' => bcrypt('password')]);
    
    $this->assertTrue(Hash::check('password', $member->password));
    $this->assertNotEquals('password', $member->password);
}

// 测试邮箱验证
public function test_email_verification()
{
    $member = Member::factory()->create(['email_verified_at' => null]);
    
    $this->assertFalse($member->hasVerifiedEmail());
    
    $member->markEmailAsVerified();
    
    $this->assertTrue($member->hasVerifiedEmail());
}

// 测试 MemberExtension 接口
public function test_member_extension_interface()
{
    $extension = new MyExtension();
    
    $this->assertIsString($extension->getIdentifier());
    $this->assertIsArray($extension->getSidebarMenus());
    $this->assertIsArray($extension->getProfileWidgets(null));
    $this->assertIsArray($extension->getStatistics(null));
}
```

### 集成测试

```php
// 测试注册流程
public function test_user_registration()
{
    $response = $this->postJson('/api/auth/register', [
        'username' => 'testuser',
        'email' => 'test@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);
    
    $response->assertStatus(201);
    $this->assertDatabaseHas('members', ['email' => 'test@example.com']);
}

// 测试登录流程
public function test_user_login()
{
    $member = Member::factory()->create(['password' => bcrypt('password')]);
    
    $response = $this->postJson('/api/auth/login', [
        'email' => $member->email,
        'password' => 'password',
    ]);
    
    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'member']);
}
```

## 性能优化提示

### 查询优化

```php
// ✅ 正确：预加载社交账号
$members = Member::with('socials')->get();

// ❌ 错误：N+1 查询
$members = Member::all();
foreach ($members as $member) {
    echo $member->socials->count(); // 每次都查询
}
```

### 缓存策略

```php
// ✅ 正确：缓存会员中心数据
$menus = Cache::remember("member.{$memberId}.menus", 3600, function () use ($member) {
    return MemberCenter::getSidebarMenus($member);
});

// ❌ 错误：每次都查询
$menus = MemberCenter::getSidebarMenus($member);
```

## 安全检查清单

开发完成后，检查以下项目：

- [ ] 密码是否使用 bcrypt 加密
- [ ] 是否使用了正确的 Guard（member）
- [ ] 用户输入是否经过验证和过滤
- [ ] 敏感信息是否在 API 返回时隐藏
- [ ] 是否有权限检查（用户只能访问自己的数据）
- [ ] Token 是否设置了合理的过期时间
- [ ] 是否防止了暴力破解（登录失败次数限制）
- [ ] 是否有 CSRF 防护（Web 表单）
- [ ] 是否有 XSS 防护（用户输入）
- [ ] 是否记录了敏感操作日志

## 常见错误及解决方案

### 错误 1：密码验证失败

```php
// ❌ 错误：直接比较密码
if ($request->password === $member->password) {
    // 永远不会匹配，因为密码是加密的
}

// ✅ 正确：使用 Hash::check
if (Hash::check($request->password, $member->password)) {
    // 密码正确
}
```

### 错误 2：使用错误的 Guard

```php
// ❌ 错误：使用默认 guard
$user = Auth::user(); // 可能返回 admin 或 null

// ✅ 正确：使用 member guard
$member = Auth::guard('member')->user();
```

### 错误 3：社会化登录账号重复

```php
// ❌ 错误：不检查邮箱是否已存在
$member = Member::create([
    'email' => $providerUser->getEmail(),
    // ...
]);
// 如果邮箱已存在，会报错

// ✅ 正确：检查并合并账号
$member = Member::where('email', $providerUser->getEmail())->first();
if (!$member) {
    $member = Member::create([...]);
}
MemberSocial::create([
    'member_id' => $member->id,
    'provider' => $provider,
    'provider_id' => $providerUser->getId(),
]);
```

### 错误 4：忘记验证权限

```php
// ❌ 错误：不检查权限
public function updateProfile(Request $request, $memberId)
{
    $member = Member::find($memberId);
    $member->update($request->all());
}

// ✅ 正确：检查权限
public function updateProfile(Request $request, $memberId)
{
    $currentMember = Auth::guard('member')->user();
    
    if ($currentMember->id != $memberId) {
        abort(403, '无权操作');
    }
    
    $member = Member::find($memberId);
    $member->update($request->validated());
}
```

## 与其他模块协作

### 实现 MemberExtension

```php
// 在业务模块中实现扩展
namespace Modules\Commerce\Extensions;

use Modules\Member\Contracts\MemberExtension;

class OrderMemberExtension implements MemberExtension
{
    // 实现接口方法
}

// 在 ServiceProvider 中注册
use Modules\Member\Facades\MemberCenter;

public function boot()
{
    MemberCenter::registerExtension(new OrderMemberExtension());
}
```

### 关联用户

```php
// 在业务模型中关联 Member
use Modules\Member\Models\Member;

class Order extends Model
{
    public function user()
    {
        return $this->belongsTo(Member::class, 'user_id');
    }
}
```

### 监听用户事件

```php
// 监听用户注册事件
Event::listen('member.registered', function ($member) {
    // 创建积分账户
    PointAccount::create(['user_id' => $member->id]);
    
    // 创建钱包
    Wallet::create(['user_id' => $member->id]);
});
```

## 版本升级注意事项

### 从 v1.x 升级到 v2.x

1. 检查 `MemberExtension` 接口是否有变更
2. 检查数据库字段是否有变更
3. 运行迁移脚本
4. 更新所有实现了 `MemberExtension` 的模块
5. 运行完整测试套件

## 紧急问题处理

### 用户无法登录

```bash
# 1. 检查用户状态
php artisan tinker
>>> $member = Member::where('email', 'user@example.com')->first()
>>> $member->status

# 2. 检查密码
>>> Hash::check('password', $member->password)

# 3. 重置密码
>>> $member->password = bcrypt('newpassword')
>>> $member->save()
```

### Token 失效

```bash
# 1. 查看 Token
>>> $member->tokens

# 2. 删除所有 Token
>>> $member->tokens()->delete()

# 3. 创建新 Token
>>> $token = $member->createToken('new-token')
>>> $token->plainTextToken
```

### 社交账号绑定错误

```bash
# 1. 查看绑定
>>> $member->socials

# 2. 删除错误的绑定
>>> MemberSocial::where('member_id', $memberId)
>>>     ->where('provider', 'wechat')
>>>     ->delete()

# 3. 重新绑定
>>> MemberSocial::create([...])
```

## 最佳实践

### 1. 使用中间件保护路由

```php
// routes/api.php
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/member/profile', [ProfileController::class, 'show']);
    Route::put('/member/profile', [ProfileController::class, 'update']);
});
```

### 2. 使用 Form Request 验证

```php
// app/Http/Requests/UpdateProfileRequest.php
class UpdateProfileRequest extends FormRequest
{
    public function rules()
    {
        return [
            'nickname' => 'required|string|max:50',
            'avatar' => 'nullable|url',
        ];
    }
}

// Controller
public function update(UpdateProfileRequest $request)
{
    $member = Auth::guard('member')->user();
    $member->update($request->validated());
}
```

### 3. 使用 Resource 格式化输出

```php
// app/Http/Resources/MemberResource.php
class MemberResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'nickname' => $this->nickname,
            'avatar' => $this->avatar,
            'email' => $this->email,
            'phone' => $this->phone ? substr($this->phone, 0, 3) . '****' . substr($this->phone, -4) : null,
            'email_verified' => $this->hasVerifiedEmail(),
            'phone_verified' => $this->hasVerifiedPhone(),
        ];
    }
}
```

## 联系与支持

- 模块维护者：[待填写]
- 问题反馈：[待填写]
- 文档更新：修改本文件后提交 PR

---

**最后更新**：2026-02-09  
**适用版本**：Member v1.0+
