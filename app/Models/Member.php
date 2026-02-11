<?php

namespace Modules\Member\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Modules\RealtimeMsg\Contracts\Messageable;

class Member extends Authenticatable implements Messageable
{
    use HasApiTokens, Notifiable, HasFactory;

    protected $table = 'members';

    protected $fillable = [
        'username',
        'email',
        'phone',
        'password',
        'nickname',
        'avatar',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'status' => 'boolean',
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
    ];

    /**
     * 获取表名（支持配置）
     */
    public function getTable()
    {
        return config('member.table', 'members');
    }

    /**
     * 社会化登录绑定
     */
    public function socials()
    {
        return $this->hasMany(MemberSocial::class, 'member_id');
    }

    /**
     * 检查是否绑定了指定的社会化登录
     */
    public function hasSocialBound(string $provider): bool
    {
        return $this->socials()->where('provider', $provider)->exists();
    }

    /**
     * 获取指定社会化登录绑定
     */
    public function getSocialBind(string $provider)
    {
        return $this->socials()->where('provider', $provider)->first();
    }

    /**
     * 邮箱是否已验证
     */
    public function hasVerifiedEmail(): bool
    {
        return !is_null($this->email_verified_at);
    }

    /**
     * 手机是否已验证
     */
    public function hasVerifiedPhone(): bool
    {
        return !is_null($this->phone_verified_at);
    }

    /**
     * 标记邮箱已验证
     */
    public function markEmailAsVerified(): bool
    {
        return $this->forceFill([
            'email_verified_at' => $this->freshTimestamp(),
        ])->save();
    }

    /**
     * 标记手机已验证
     */
    public function markPhoneAsVerified(): bool
    {
        return $this->forceFill([
            'phone_verified_at' => $this->freshTimestamp(),
        ])->save();
    }

    /**
     * Messageable 接口实现
     */
    public function getMessageableId(): int
    {
        return $this->id;
    }

    public function getMessageableType(): string
    {
        return static::class;
    }

    public function getMessageableName(): string
    {
        return $this->nickname ?? $this->username;
    }

    public function getMessageableAvatar(): ?string
    {
        return $this->avatar;
    }

    public function getBroadcastIdentifier(): string
    {
        return 'member.' . $this->id;
    }

    /**
     * 配置 Factory
     */
    protected static function newFactory()
    {
        return \Modules\Member\Database\Factories\MemberFactory::new();
    }
}
