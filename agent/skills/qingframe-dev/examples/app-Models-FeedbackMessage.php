<?php

namespace Addons\feedback\app\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackMessage extends Model
{
    protected $table = 'feedback_message';

    public $timestamps = false;

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $fillable = [
        'uniacid', 'uid', 'nickname', 'mobile', 'title', 'content',
        'reply', 'reply_uid', 'status', 'reply_time', 'createtime',
    ];

    protected $casts = [
        'id'         => 'integer',
        'uniacid'    => 'integer',
        'uid'        => 'integer',
        'reply_uid'  => 'integer',
        'status'     => 'integer',
        'reply_time' => 'integer',
        'createtime' => 'integer',
    ];
}
