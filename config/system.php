<?php

return [
    'name'=>env('APP_NAME'),
    'url'=>env('APP_URL'),
    'identity'=>env('APP_IDENTITY', 'swa_framework_laravel'),
    'version'=>env("APP_VERSION",'1.9.26'),
    'versionCode'=>env('APP_RELEASE',2026071001),
    'defaultModule'=>env('APP_MODULE',''),
    'debugMode'=>(bool)env('APP_DEBUG', false),
    'setting'=>array(
        'charset'=>'utf-8',
        'cache'=>'mysql',
        'timezone'=>env('APP_TIMEZONE','Asia/Shanghai'),
        'memory_limit'=>env('INI_MEMORY','256M'),
        'filemode'=>'0644',
        'authkey'=>env('APP_AUTHKEY',''),
        'founder'=>env('APP_FOUNDER',1),
        'development'=>env('APP_DEVELOPMENT', 0),
        'referrer'=>0,
        'memcache'=>array(
            'server'=>'',
            'port'=>11211,
            'pconnect'=>1,
            'timeout'=>30,
            'session'=>1
        ),
        'proxy'=>['host'=>'','auth'=>''],
        'force_https'=>env('APP_FORCE_HTTPS', 0),
        'force_domain'=>env('APP_FORCE_DOMAIN', ''),
        'addon_dir'=>env('APP_ADDON_DIR', 'public/addons'),
        'addon_prefix'=>env('APP_MODULE_PREFIX', 'laravel_module_')
    ),
    'site'=>array(
        'id'=>env('APP_SITEID',0),
        'key'=>env('APP_AUTHKEY',''),
        'name'=>env('APP_NAME', 'qingwork'),
        'uniacid'=>env('APP_UNIACID', 0)
    ),
    'safe'=>array(
        'min_password_len'=>env('APP_PASSPORT_LEN', 6),
        'security_entrance'=>env('APP_SECURITY_ENTRANCE', '')
    ),
    'upload'=>array(
        'image'=>array('extentions'=>['gif', 'jpg', 'jpeg', 'png'],'limit'=>5000),
        'attachdir'=>'storage',
        'media'=>array('extentions'=>array('mp3','mp4','mov','avi','rm','rmvb','m3u8','amr','acc','3gp','vod'),'limit'=>5000)
    ),
    'cdn'=>[
        'header_column'=>env('CDN_REAL_IP_HEADER', 'x-forwarded-for')
    ],
    'log'=>[
        'slow_query_threshold'=>env('LOG_SLOW_QUERY', 0),
        'auto_clear_plan'=>env('LOG_AUTO_CLEAR', '')
    ]
];
