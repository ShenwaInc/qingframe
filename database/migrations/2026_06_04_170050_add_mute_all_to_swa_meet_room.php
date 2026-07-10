<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMuteAllToSwaMeetRoom extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('swa_meet_room', function (Blueprint $table) {
            $table->tinyInteger('mute_all')->default(0)->comment('全员静音: 0=关闭 1=开启');
        });
    }

    public function down()
    {
        Schema::table('swa_meet_room', function (Blueprint $table) {
            $table->dropColumn('mute_all');
        });
    }
}
