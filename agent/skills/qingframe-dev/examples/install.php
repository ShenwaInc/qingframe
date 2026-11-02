<?php

namespace Addons\feedback;

/**
 * 留言板反馈模块安装脚本
 * 说明：数据库迁移由系统在安装时自动执行（迁移文件位于 database/migrations 目录），
 * 此处仅做安装前的环境检查等逻辑。
 */

use Illuminate\Support\Facades\Schema;

// 安装前检查：确认 Laravel 基础环境可用
if (!class_exists(\Illuminate\Support\Facades\Schema::class)) {
    $FINISH = false;
    return;
}

// 安装成功后，系统会自动执行数据库迁移，无需在此手动 migrate
$FINISH = true;
