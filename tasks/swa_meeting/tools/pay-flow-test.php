<?php
/**
 * pay-flow-test.php — 支付链路行为测试（SM-022）
 *
 * 覆盖（不需要真实支付服务，直接测模块侧契约）：
 *   1. PayGateway 可用性探测与服务不可用时的降级原因
 *   2. 支付回调 payResult：履约（套餐/加量包到账）、幂等、金额不一致拦截、订单不存在
 *   3. 退款回调 refundResult：套餐降级免费版、加量包余额归零、幂等
 *   4. 后台退款兜底：未走在线支付的订单直接本地逆向
 *
 * 幂等：每轮清理订单/订阅/加量包/套餐与支付流水后重建。
 * 用法：php tasks/swa_meeting/tools/pay-flow-test.php
 */
require dirname(__DIR__, 3) . '/vendor/autoload.php';
$app = require dirname(__DIR__, 3) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!defined('MICRO_SERVER')) define('MICRO_SERVER', base_path('servers/'));

use Illuminate\Support\Facades\Schema;
use Addons\swa_meeting\app\Services\PayGateway;
use Addons\swa_meeting\app\Services\QuotaService;
use Addons\swa_meeting\app\Controllers\app\MeetingAppController;

// 建表
$MIG = dirname(__DIR__, 3) . '/addons/swa_meeting/database/migrations/';
foreach (glob($MIG . '*.php') as $path) {
    $src = file_get_contents($path);
    if (!preg_match('/class\s+(\w+)\s+extends\s+Migration/i', $src, $m)) continue;
    require_once $path;
    try { (new $m[1])->up(); } catch (\Throwable $e) { /* 表已存在等 */ }
}

$uniacid = 1; $uid = 1; $now = time();
foreach (['swa_meet_order','swa_meet_user_package','swa_meet_boost_buy','swa_meet_package','swa_meet_usage_log'] as $t) {
    if (Schema::hasTable($t)) DB::table($t)->delete();
}
if (!DB::table('swa_meet_user')->where('id', $uid)->exists()) {
    DB::table('swa_meet_user')->insert([
        'id'=>$uid,'uniacid'=>$uniacid,'userid'=>100,'username'=>'13800000001','mobile'=>'13800000001',
        'nickname'=>'支付测试','status'=>1,'openid'=>'oTEST_openid_001','createtime'=>$now,'updatetime'=>$now,
    ]);
}
global $_W; $_W['uniacid'] = $uniacid;

$pass = 0; $fail = 0;
function chk($n, $cond, $extra = '') { global $pass, $fail; if ($cond) { $pass++; echo "PASS  $n\n"; } else { $fail++; echo "FAIL  $n  $extra\n"; } }
function makeOrder($uniacid, $uid, $otype, $itemId, $title, $rmb, $minutes, $status = 0) {
    $now = time();
    return DB::table('swa_meet_order')->insertGetId([
        'uniacid'=>$uniacid,'ordersn'=>'T' . $now . mt_rand(1000,9999),'title'=>$title,'uid'=>$uid,
        'rmb'=>$rmb,'after'=>0,'status'=>$status,'otype'=>$otype,'item_id'=>$itemId,'item_title'=>$title,
        'minutes'=>$minutes,'months'=>$otype==='package'?1:0,'paytime'=>$status?$now:0,
        'pay_channel'=>'','pay_remark'=>'','refund_status'=>0,'refundtime'=>0,
        'createtime'=>$now,'updatetime'=>$now,
    ]);
}

/* 1. 可用性探测 */
$site = new Addons\swa_meeting\site();
echo "\n【1】支付服务探测\n";
$avail = PayGateway::available();
chk('1.1 available() 返回布尔', is_bool($avail));
chk('1.2 不可用时能给出原因', $avail || PayGateway::unavailableReason() !== '', PayGateway::unavailableReason());
chk('1.3 服务实例与探测一致', ($avail && PayGateway::service() !== null) || (!$avail && PayGateway::service() === null));

/* 2. 支付回调履约 */
echo "\n【2】支付回调 payResult\n";
$pkgId = QuotaService::defaultPackage($uniacid)['id'];
$paidId = makeOrder($uniacid, $uid, 'package', $pkgId, '免费版', 0.01, 60);
$paid = (array)DB::table('swa_meet_order')->where('id', $paidId)->first();

$ret = $site->payResult(['tid'=>$paid['ordersn'], 'fee'=>'0.01', 'type'=>'wechat', 'from'=>'notify']);
chk('2.1 回调返回 success', $ret === 'success', var_export($ret, true));
$after = (array)DB::table('swa_meet_order')->where('id', $paidId)->first();
chk('2.2 订单置为已支付并记录渠道', (int)$after['status'] === 1 && $after['pay_channel'] === 'wechat', json_encode($after, JSON_UNESCAPED_UNICODE));

$sub = (array)DB::table('swa_meet_user_package')->where('uniacid',$uniacid)->where('uid',$uid)->first();
chk('2.3 履约后用户已绑定套餐', !empty($sub['id']) && (int)$sub['package_id'] === (int)$pkgId);

$ret2 = $site->payResult(['tid'=>$paid['ordersn'], 'fee'=>'0.01', 'type'=>'wechat', 'from'=>'notify']);
chk('2.4 重复回调幂等（仍返回 success）', $ret2 === 'success');

$badId = makeOrder($uniacid, $uid, 'package', $pkgId, '金额校验', 99, 60);
$bad = (array)DB::table('swa_meet_order')->where('id', $badId)->first();
$retBad = $site->payResult(['tid'=>$bad['ordersn'], 'fee'=>'0.01', 'type'=>'wechat']);
chk('2.5 金额不一致被拦截', is_array($retBad) && (int)($retBad['errno'] ?? 0) !== 0, json_encode($retBad));

$retNo = $site->payResult(['tid'=>'NOT_EXIST_ORDER', 'fee'=>'1']);
chk('2.6 未知订单号被拒绝', is_array($retNo) && (int)($retNo['errno'] ?? 0) !== 0);
$retEmpty = $site->payResult(['fee'=>'1']);
chk('2.7 缺少订单号被拒绝', is_array($retEmpty) && (int)($retEmpty['errno'] ?? 0) !== 0);

/* 3. 加量包订单到账 */
echo "\n【3】加量包订单\n";
$boostId = DB::table('swa_meet_boost')->insertGetId([
    'uniacid'=>$uniacid,'title'=>'测试加量包','minutes'=>100,'price'=>10,
    'displayorder'=>0,'status'=>1,'createtime'=>$now,'updatetime'=>$now,
]);
$bOrderId = makeOrder($uniacid, $uid, 'boost', $boostId, '测试加量包', 10, 100);
$bOrder = (array)DB::table('swa_meet_order')->where('id', $bOrderId)->first();
$site->payResult(['tid'=>$bOrder['ordersn'], 'fee'=>'10', 'type'=>'alipay']);
$buy = (array)DB::table('swa_meet_boost_buy')->where('order_id', $bOrderId)->first();
chk('3.1 加量包到账记录生成（余额=100）', !empty($buy['id']) && (int)$buy['minutes_left'] === 100, json_encode($buy, JSON_UNESCAPED_UNICODE));
$quota = QuotaService::quota($uniacid, $uid);
chk('3.2 可用时长包含加量包余额', $quota['boost_left'] === 100, json_encode($quota, JSON_UNESCAPED_UNICODE));

/* 4. 退款回调逆向 */
echo "\n【4】退款回调 refundResult\n";
// 升级到付费套餐后再退款
$proId = DB::table('swa_meet_package')->insertGetId([
    'uniacid'=>$uniacid,'title'=>'专业版','minutes'=>1000,'max_members'=>100,'validity_days'=>30,
    'original_price'=>0,'price'=>99,'member_price'=>0,'displayorder'=>0,'status'=>1,'is_default'=>0,
    'createtime'=>$now,'updatetime'=>$now,
]);
QuotaService::assignPackage($uniacid, $uid, $proId);
$proOrderId = makeOrder($uniacid, $uid, 'package', $proId, '专业版', 99, 1000, 1);
$proOrder = (array)DB::table('swa_meet_order')->where('id', $proOrderId)->first();
$r1 = $site->refundResult(['tid'=>$proOrder['ordersn'], 'out_trade_no'=>'x', 'refund_amount'=>'99']);
chk('4.1 退款回调返回 success', $r1 === 'success', var_export($r1, true));
$proOrderAfter = (array)DB::table('swa_meet_order')->where('id', $proOrderId)->first();
chk('4.2 订单标记已退款', (int)$proOrderAfter['refund_status'] === 2 && (int)$proOrderAfter['refundtime'] > 0);
$subAfter = (array)DB::table('swa_meet_user_package')->where('uniacid',$uniacid)->where('uid',$uid)->first();
chk('4.3 套餐降级回默认免费版', (int)$subAfter['package_id'] === (int)$pkgId, json_encode($subAfter, JSON_UNESCAPED_UNICODE));

$r1b = $site->refundResult(['tid'=>$proOrder['ordersn']]);
chk('4.4 重复退款回调幂等', $r1b === 'success');

$rBoost = $site->refundResult(['tid'=>$bOrder['ordersn']]);
$buyAfter = (array)DB::table('swa_meet_boost_buy')->where('order_id', $bOrderId)->first();
chk('4.5 加量包退款后余额归零且作废', $rBoost === 'success' && (int)$buyAfter['minutes_left'] === 0 && (int)$buyAfter['status'] === 2, json_encode($buyAfter, JSON_UNESCAPED_UNICODE));

/* 5. 后台退款兜底（本地逆向） */
echo "\n【5】后台手动确认与兜底退款\n";
$localId = makeOrder($uniacid, $uid, 'boost', $boostId, '线下补款', 10, 100, 0);
chk('5.1 手动确认支付（fulfillOrder）', MeetingAppController::fulfillOrder($localId) === true);
$localBuy = (array)DB::table('swa_meet_boost_buy')->where('order_id', $localId)->first();
chk('5.2 手动确认后余额到账', (int)$localBuy['minutes_left'] === 100);
chk('5.3 本地逆向（revertOrder）', MeetingAppController::revertOrder($localId) === true);
$localBuy2 = (array)DB::table('swa_meet_boost_buy')->where('order_id', $localId)->first();
chk('5.4 逆向后退款标记与余额回收', (int)$localBuy2['minutes_left'] === 0 && (int)$localBuy2['status'] === 2
    && (int)DB::table('swa_meet_order')->where('id',$localId)->value('refund_status') === 2);

echo "\n=== {$pass} pass / {$fail} fail ===\n";
