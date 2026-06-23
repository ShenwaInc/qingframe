<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Modules extends Model
{
    //
    protected $table = 'modules';
    protected $primaryKey = 'mid';
    public $timestamps = false;

    protected $fillable = [
        'mid',
        'name',
        'application_type',
        'type',
        'title',
        'version',
        'ability',
        'description',
        'author',
        'url',
        'settings',
        'subscribes',
        'handles',
        'isrulefields',
        'issystem',
        'target',
        'iscard',
        'permissions',
        'title_initial',
        'wxapp_support',
        'welcome_support',
        'oauth_type',
        'webapp_support',
        'phoneapp_support',
        'account_support',
        'xzapp_support',
        'aliapp_support',
        'logo',
        'baiduapp_support',
        'toutiaoapp_support',
        'from',
        'cloud_record',
        'sections',
        'label',
        'status'
    ];

}
