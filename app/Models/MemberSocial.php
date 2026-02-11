<?php

namespace Modules\Member\Models;

use Illuminate\Database\Eloquent\Model;

class MemberSocial extends Model
{
    protected $table = 'member_socials';

    protected $fillable = [
        'member_id',
        'provider',
        'provider_id',
        'nickname',
        'avatar',
        'raw',
    ];

    protected $casts = [
        'raw' => 'array',
    ];

    /**
     * 关联会员
     */
    public function member()
    {
        $model = config('member.model', Member::class);
        return $this->belongsTo($model, 'member_id');
    }
}
