<?php
/**
 * quota-service-test.php — 套餐配额服务行为测试（SM-021）
 *
 * 覆盖：免费版自动创建、加量包余额叠加、视频倍数计费、结算幂等、
 * 超额先月度后加量包 + 透支记录、跨月重置、语音不计倍数、套餐限额、升级换套餐。
 *
 * 幂等：每轮清理订阅/会议/流水/套餐测试数据后重建。
 * 用法：php tasks/swa_meeting/tools/quota-service-test.php
 */
require dirname(__DIR__, 3) . '/vendor/autoload.php';
$app = require dirname(__DIR__, 3) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!defined('MICRO_SERVER')) { define('MICRO_SERVER', '/tmp/microservers/'); }

use Illuminate\Support\Facades\Schema;
use Addons\swa_meeting\app\Services\QuotaService;

$MIG = dirname(__DIR__, 3) . '/addons/swa_meeting/database/migrations/';
foreach (glob($MIG . '*.php') as $path) {
    $src = file_get_contents($path);
    preg_match('/class\s+(\w+)\s+extends\s+Migration/i', $src, $m);
    if (!$m) continue;
    require_once $path;
    try { (new $m[1])->up(); } catch (\Throwable $e) { echo "MIG ERR " . basename($path) . ': ' . $e->getMessage() . "\n"; }
}
echo "migrated\n";

$U = 1;
$uniacid = 1;
$now = time();

// 幂等：清理上一轮测试数据（用户保留）
foreach (['swa_meet_usage_log','swa_meet_user_package','swa_meet_boost_buy','swa_meet_boost','swa_meet_package','swa_meet_room'] as $t) {
    if (Schema::hasTable($t)) { DB::table($t)->delete(); }
}
DB::table('swa_meet_setting')->where('name', 'video_multiplier')->delete();

// 造用户
if (!DB::table('swa_meet_user')->where('id', $U)->exists()) {
    DB::table('swa_meet_user')->insert(['id'=>$U,'uniacid'=>$uniacid,'userid'=>100,'username'=>'13800000001','mobile'=>'13800000001','nickname'=>'测试','status'=>1,'createtime'=>$now,'updatetime'=>$now]);
}

$pass = 0; $fail = 0;
function chk($n, $cond, $extra='') { global $pass, $fail; if ($cond) { $pass++; echo "PASS  $n\n"; } else { $fail++; echo "FAIL  $n  $extra\n"; } }

// 1. 自动分配免费版
$q = QuotaService::quota($uniacid, $U);
chk('1 自动创建免费版（每月 60 分钟，is_default=1）', $q['ok'] && $q['is_default'] === 1 && $q['monthly_minutes'] === 60 && $q['available'] === 60, json_encode($q, JSON_UNESCAPED_UNICODE));
chk('1b 免费版定义价格 0 / 永久', (int)DB::table('swa_meet_package')->where('id',$q['package_id'])->value('price') === 0
    && (int)DB::table('swa_meet_package')->where('id',$q['package_id'])->value('validity_days') === 0);

// 2. 加量包余额叠加
QuotaService::grantBoost($uniacid, $U, 120, 0, '测试加量包', '单测', 'gift');
$q = QuotaService::quota($uniacid, $U);
chk('2 加量包余额叠加（60+120=180）', $q['boost_left'] === 120 && $q['available'] === 180, json_encode($q, JSON_UNESCAPED_UNICODE));

// 3. 视频倍数 2 → 10 分钟会议计费 20
DB::table('swa_meet_setting')->insert(['uniacid'=>$uniacid,'name'=>'video_multiplier','value'=>'2','createtime'=>$now,'updatetime'=>$now,'status'=>1]);
chk('3 视频倍数读取=2', QuotaService::videoMultiplier($uniacid) === 2.0);
$roomId = DB::table('swa_meet_room')->insertGetId(['uniacid'=>$uniacid,'title'=>'单测会议','uid'=>$U,'mode'=>0,'share'=>'','profile'=>'480p','meeting_type'=>'video','createtime'=>$now-600,'endtime'=>$now,'status'=>2,'updatetime'=>$now]);
$room = (array)DB::table('swa_meet_room')->where('id',$roomId)->first();
$res = QuotaService::settleRoom($uniacid, $room);
chk('3b 结算 10 分钟 ×2 = 20 计费', $res['settled'] && $res['charge'] === 20 && $res['from_monthly'] === 20 && $res['from_boost'] === 0, json_encode($res));
$q = QuotaService::quota($uniacid, $U);
chk('3c 月度已用 20、可用 160', $q['monthly_used'] === 20 && $q['available'] === 160, json_encode($q, JSON_UNESCAPED_UNICODE));

// 4. 幂等：重复结算不重复扣
$res2 = QuotaService::settleRoom($uniacid, (array)DB::table('swa_meet_room')->where('id',$roomId)->first());
$q = QuotaService::quota($uniacid, $U);
chk('4 重复结算幂等（仍 20/160）', !$res2['settled'] && $q['monthly_used'] === 20, json_encode($q, JSON_UNESCAPED_UNICODE));

// 5. 超额扣加量包：会议 200 分钟（计费 400）→ 月度剩 40 → 扣 40，加量包扣 360？余额仅 120 → 实际扣 120，缺口 240
$roomId2 = DB::table('swa_meet_room')->insertGetId(['uniacid'=>$uniacid,'title'=>'长会','uid'=>$U,'mode'=>0,'share'=>'','profile'=>'480p','meeting_type'=>'video','createtime'=>$now-12000,'endtime'=>$now,'status'=>2,'updatetime'=>$now]);
$res3 = QuotaService::settleRoom($uniacid, (array)DB::table('swa_meet_room')->where('id',$roomId2)->first());
$q = QuotaService::quota($uniacid, $U);
chk('5 超额先扣月度再扣加量包（charge=400, 实扣月40/包120, 透支240）', $res3['charge'] === 400 && $res3['from_monthly'] === 40 && $res3['from_boost'] === 120 && $res3['over'] === 240, json_encode($res3));
chk('5b 额度耗尽 available=0', $q['available'] === 0 && $q['monthly_used'] === 60 && $q['boost_left'] === 0, json_encode($q, JSON_UNESCAPED_UNICODE));

// 6. 跨月重置
DB::table('swa_meet_user_package')->where('uniacid',$uniacid)->where('uid',$U)->update(['period_key'=>'2026-10','minutes_used'=>60]);
$q = QuotaService::quota($uniacid, $U);
chk('6 跨月自动重置已用（used=0, 可用 60）', $q['monthly_used'] === 0 && $q['available'] === 60 && $q['period_key'] === date('Y-m'), json_encode($q, JSON_UNESCAPED_UNICODE));

// 7. 语音会议不受倍数影响
DB::table('swa_meet_user_package')->where('uniacid',$uniacid)->where('uid',$U)->update(['minutes_used'=>0]);
$roomId3 = DB::table('swa_meet_room')->insertGetId(['uniacid'=>$uniacid,'title'=>'语音会','uid'=>$U,'mode'=>0,'share'=>'','profile'=>'480p','meeting_type'=>'audio','createtime'=>$now-600,'endtime'=>$now,'status'=>2,'updatetime'=>$now]);
$res4 = QuotaService::settleRoom($uniacid, (array)DB::table('swa_meet_room')->where('id',$roomId3)->first());
chk('7 语音会议不计倍数（10 分钟 = 10）', $res4['charge'] === 10, json_encode($res4));

// 8. 套餐限额 max_members
chk('8 免费版单场限额 10 人', QuotaService::maxMembers($uniacid, $U) === 10, (string)QuotaService::maxMembers($uniacid, $U));

// 9. 换套餐（升级）当月已用归零、月度额度变化
$pid = DB::table('swa_meet_package')->insertGetId(['uniacid'=>$uniacid,'title'=>'专业版','minutes'=>1000,'max_members'=>100,'validity_days'=>30,'original_price'=>0,'price'=>99,'member_price'=>0,'displayorder'=>0,'status'=>1,'is_default'=>0,'createtime'=>$now,'updatetime'=>$now]);
QuotaService::assignPackage($uniacid, $U, $pid);
$q = QuotaService::quota($uniacid, $U);
chk('9 升级后月度 1000、已用归零、限额 100', $q['monthly_minutes'] === 1000 && $q['monthly_used'] === 0 && QuotaService::maxMembers($uniacid,$U) === 100, json_encode($q, JSON_UNESCAPED_UNICODE));

echo "\n=== {$pass} pass / {$fail} fail ===\n";
