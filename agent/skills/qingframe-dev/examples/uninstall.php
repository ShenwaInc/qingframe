<?php

namespace Addons\feedback;

/**
 * 留言板反馈模块卸载脚本
 * 说明：卸载时系统不会自动逆向迁移数据库，
 * 必须在此手动删除应用创建的数据表，清理应用运行产生的数据。
 */

use Illuminate\Support\Facades\Schema;

// 删除应用创建的数据表
Schema::dropIfExists('feedback_message');

$FINISH = true;
