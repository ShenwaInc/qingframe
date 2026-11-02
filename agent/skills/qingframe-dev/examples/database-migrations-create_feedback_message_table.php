<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFeedbackMessageTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('feedback_message')) {
            Schema::create('feedback_message', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->integer('uniacid')->unsigned()->default(0)->comment('平台ID');
                $table->integer('uid')->unsigned()->default(0)->comment('提交用户ID，0表示匿名');
                $table->string('nickname', 50)->default('')->comment('昵称');
                $table->string('mobile', 20)->default('')->comment('联系电话');
                $table->string('title', 128)->default('')->comment('留言标题');
                $table->text('content')->comment('留言内容');
                $table->text('reply')->nullable()->comment('管理员回复');
                $table->integer('reply_uid')->unsigned()->default(0)->comment('回复管理员ID');
                $table->tinyInteger('status')->default(0)->comment('状态：0待处理 1已回复 2已忽略');
                $table->integer('reply_time')->unsigned()->default(0)->comment('回复时间戳');
                $table->integer('createtime')->unsigned()->default(0)->comment('创建时间戳');
                $table->index('uniacid');
                $table->index('uid');
                $table->index('status');
                $table->index('createtime');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('feedback_message');
    }
}
