<?php
/**
 * console-json-smoke-test.php — 控制台 JSON 接口冒烟测试（SM-018）
 *
 * 背景：框架 DB 连接是 PDO::FETCH_ASSOC（微擎惯例），Query Builder 的
 * get()/first() 元素是关联数组而非 stdClass。历史代码多处按 Laravel 教科书
 * 写了 $row->field / array_map(..., $list) / success($collection)：
 *   - array_map 收到 Collection 直接 TypeError（500）
 *   - $row-> 对数组访问直接 Fatal（500）
 *   - success($collection) 的 is_array() 为 false，数据落 msg 字段，前端 data 空
 * 三种都会表现为「页面统计正常、列表/下拉空白」，且只在有数据时触发。
 *
 * 本脚本在本地库建全表 + 造数据，直接调用控制器方法实测全部 opt=json 类接口。
 * 幂等可重复执行（建表走迁移守卫、数据有 count 守卫）。
 *
 * 用法：php tasks/swa_meeting/tools/console-json-smoke-test.php
 */
require dirname(__DIR__, 3) . '/vendor/autoload.php';
$app = require dirname(__DIR__, 3) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
if (!defined('MICRO_SERVER')) { define('MICRO_SERVER', '/tmp/microservers/'); }

$MIG = dirname(__DIR__, 3) . '/addons/swa_meeting/database/migrations/';
$files = [
    '2026_05_08_000001_create_swa_meet_room_table.php',
    '2026_05_08_000002_create_swa_meet_setting_table.php',
    '2026_05_08_000005_add_viptime_password_to_meet_user.php',
    '2026_05_09_000001_add_mobile_to_meet_user.php',
    '2026_05_14_000001_add_meeting_type_to_swa_meet_room.php',
    '2026_06_04_170050_add_mute_all_to_swa_meet_room.php',
    '2026_07_18_113500_add_credit_to_swa_meet_user_table.php',
    '2026_07_18_113501_create_swa_meet_credit_log_table.php',
    '2026_07_18_113500_add_credit_to_swa_meet_user_table.php',
    '2026_07_18_113501_create_swa_meet_credit_log_table.php',
    '2026_07_18_113501_add_gift_credit_to_meet_user.php',
    '2026_10_15_000001_add_uniacid_to_swa_meet_credit_pack.php',
    '2026_11_04_000001_add_room_no_to_swa_meet_room.php',
    '2026_05_08_000003_create_swa_meet_user_table.php',
    '2026_05_08_000004_create_swa_meet_order_table.php',
    '2026_05_08_000005_add_viptime_password_to_meet_user.php',
    '2026_05_09_000001_add_mobile_to_meet_user.php',
    '2026_07_18_172500_create_swa_meet_credit_pack_table.php',
    '2026_11_06_000001_create_swa_meet_record_table.php',
    '2026_11_06_000002_create_swa_meet_package_table.php',
    '2026_11_06_000003_create_swa_meet_user_package_table.php',
    '2026_11_07_000001_create_swa_meet_boost_table.php',
    '2026_11_07_000002_create_swa_meet_boost_buy_table.php',
    '2026_11_07_000003_create_swa_meet_boost_use_table.php',
];
foreach ($files as $f) {
    $path = $MIG . $f;
    if (!is_file($path)) { echo "SKIP $f\n"; continue; }
    $src = file_get_contents($path);
    preg_match('/class\s+(\w+)\s+extends\s+Migration/i', $src, $m);
    if (class_exists($m[1], false) || (require_once $path) === 1) {}
    (new $m[1])->up();
}
echo "migrated all\n";

$now = time();
// 用户
if (!DB::table('swa_meet_user')->count()) {
    DB::table('swa_meet_user')->insert([
        'uniacid' => 1, 'userid' => 100, 'username' => '13800000001', 'mobile' => '13800000001',
        'nickname' => '测试用户', 'realname' => '测试', 'avatar' => '', 'status' => 1,
        'createtime' => $now, 'updatetime' => $now,
    ]);
}
// 套餐
if (!DB::table('swa_meet_package')->count()) {
    DB::table('swa_meet_package')->insert([
        'uniacid' => 1, 'title' => '冒烟套餐', 'minutes' => 1000, 'max_members' => 0,
        'validity_days' => 30, 'original_price' => 100, 'price' => 50, 'member_price' => 40,
        'displayorder' => 1, 'status' => 1, 'createtime' => $now, 'updatetime' => $now,
    ]);
}
$pkgId = DB::table('swa_meet_package')->value('id');
// 持包
if (!DB::table('swa_meet_user_package')->count()) {
    DB::table('swa_meet_user_package')->insert([
        'uniacid' => 1, 'uid' => 1, 'package_id' => $pkgId, 'package_title' => '冒烟套餐',
        'minutes_total' => 1000, 'minutes_left' => 600, 'expiretime' => $now + 86400 * 20,
        'source' => 'gift', 'order_id' => 0, 'status' => 1, 'createtime' => $now, 'updatetime' => $now,
    ]);
}
$upId = DB::table('swa_meet_user_package')->value('id');
// 加量包
if (!DB::table('swa_meet_boost')->count()) {
    DB::table('swa_meet_boost')->insert([
        'uniacid' => 1, 'title' => '冒烟加量包', 'minutes' => 500, 'price' => 30,
        'displayorder' => 1, 'status' => 1, 'createtime' => $now, 'updatetime' => $now,
    ]);
}
// 冒烟可重复跑：清掉历轮 copy 出的副本，避免 value('id') 取到无序的副本行
DB::table('swa_meet_boost')->where('title', 'like', '%（副本）%')->delete();
$boostId = (int)DB::table('swa_meet_boost')->where('status', 1)->orderBy('id')->value('id');
// 购买记录 + 使用账本
if (!DB::table('swa_meet_boost_buy')->count()) {
    DB::table('swa_meet_boost_buy')->insert([
        'uniacid' => 1, 'uid' => 1, 'boost_id' => $boostId, 'boost_title' => '冒烟加量包',
        'minutes' => 500, 'price' => 0, 'source' => 'gift', 'order_id' => 0, 'status' => 1,
        'createtime' => $now, 'updatetime' => $now,
    ]);
}
if (!DB::table('swa_meet_boost_use')->count()) {
    DB::table('swa_meet_boost_use')->insert([
        'uniacid' => 1, 'uid' => 1, 'buy_id' => 1, 'boost_id' => $boostId, 'boost_title' => '冒烟加量包',
        'package_id' => $upId, 'package_title' => '冒烟套餐', 'minutes' => 500,
        'minutes_before' => 600, 'minutes_after' => 1100, 'createtime' => $now,
    ]);
}
echo "data ready\n";

global $_W;
$_W['uniacid'] = 1;
$CM = new Addons\swa_meeting\app\Controllers\web\ConsoleManageController();
$MW = new Addons\swa_meeting\app\Controllers\web\MeetingWebController();

function call($ctrl, $method, $params) {
    $req = Request::create('/console/m/swa_meeting/x', 'GET', $params);
    try {
        $resp = $ctrl->$method($req);
        $body = json_decode($resp->getContent(), true);
        $code = $body['code'] ?? 'NOJSON';
        return [$code, $body];
    } catch (\Throwable $e) {
        return ['EXC', $e->getMessage()];
    }
}

$cases = [
    ['package 列表(2条,持有数)', $CM, 'package', ['opt' => 'json'], fn($b) => count($b['data']['list'] ?? []) >= 1 && isset($b['data']['list'][0]['holding_count'])],
    ['packageRecord 列表(行级派生)', $CM, 'packageRecord', ['opt' => 'json', 'scope' => 'all'], fn($b) => isset($b['data']['list'][0]['state']) && isset($b['data']['list'][0]['user_name'])],
    ['packageRecord 调整', $CM, 'packageRecord', ['opt' => 'update', 'id' => $upId, 'minutes_left' => 500, 'expire_date' => '2026-12-01'], fn($b) => ($b['code'] ?? 1) === 0],
    ['boost 列表(用量派生)', $CM, 'boost', ['opt' => 'json'], fn($b) => isset($b['data']['list'][0]['usage_times'])],
    ['boostBuy 列表', $CM, 'boostBuy', ['opt' => 'json', 'scope' => 'all'], fn($b) => isset($b['data']['list'][0]['user_name'])],
    ['boostBuy 用户搜索', $CM, 'boostBuy', ['opt' => 'user_search', 'keyword' => '测试'], fn($b) => count($b['data'] ?? []) >= 1],
    ['boostBuy 用户持包', $CM, 'boostBuy', ['opt' => 'user_packages', 'uid' => 1], fn($b) => count($b['data'] ?? []) >= 1],
    ['boostBuy 加量包选项', $CM, 'boostBuy', ['opt' => 'boost_options'], fn($b) => count($b['data'] ?? []) >= 1],
    ['boostBuy 发放grant', $CM, 'boostBuy', ['opt' => 'grant', 'uid' => 1, 'boost_id' => $boostId, 'package_id' => $upId], fn($b) => ($b['code'] ?? 1) === 0 && ($b['data'] ?? 0) > 0],
    ['boostUse 列表', $CM, 'boostUse', ['opt' => 'json'], fn($b) => isset($b['data']['list'][0]['user_name'])],
    ['user 列表', $MW, 'user', ['opt' => 'json'], fn($b) => count($b['data']['list'] ?? []) >= 1],
    ['user 编辑提交(手机号)', $MW, 'user', ['opt' => 'update', 'id' => 1, 'row' => ['nickname' => '改名用户', 'mobile' => '13900000001']], fn($b) => ($b['code'] ?? 1) === 0],
    ['log 会议列表', $MW, 'log', ['opt' => 'json'], fn($b) => ($b['code'] ?? 1) === 0],
    ['attachment 附件列表(空)', $MW, 'user', ['opt' => 'attachment_list'], fn($b) => ($b['code'] ?? 1) === 0],
    ['package 发放grant', $MW, 'user', ['opt' => 'package_grant', 'uid' => 1, 'package_id' => $pkgId], fn($b) => ($b['code'] ?? 1) === 0 && ($b['data'] ?? 0) > 0],
    ['user 套餐选项(data为数组)', $MW, 'user', ['opt' => 'package_options'], fn($b) => is_array($b['data'] ?? null) && count($b['data']) >= 1],
    ['用户持包列表(data为数组)', $MW, 'user', ['opt' => 'packages', 'uid' => 1], fn($b) => is_array($b['data'] ?? null) && count($b['data']) >= 1],
    ['管理员下拉(data为数组)', $MW, 'log', ['opt' => 'admins'], fn($b) => is_array($b['data'] ?? null) && count($b['data']) >= 1],
    ['boostBuy 用户搜索(data为数组)', $CM, 'boostBuy', ['opt' => 'user_search', 'keyword' => '测试'], fn($b) => is_array($b['data'] ?? null) && count($b['data']) >= 1],
    ['boostBuy 加量包选项(data为数组)', $CM, 'boostBuy', ['opt' => 'boost_options'], fn($b) => is_array($b['data'] ?? null) && count($b['data']) >= 1],
    ['boost 复制定义', $CM, 'boost', ['opt' => 'copy', 'id' => $boostId], fn($b) => ($b['code'] ?? 1) === 0 && !empty($b['data']['editUrl'])],
    ['boostBuy 按加量包筛选', $CM, 'boostBuy', ['opt' => 'json', 'scope' => 'all', 'boost_id' => $boostId], fn($b) => ($b['code'] ?? 1) === 0 && count($b['data']['list'] ?? []) >= 1],
    ['boostBuy 调整备注', $CM, 'boostBuy', ['opt' => 'update', 'id' => 1, 'remark' => '冒烟备注'], fn($b) => ($b['code'] ?? 1) === 0],
    ['boostUse 按加量包筛选', $CM, 'boostUse', ['opt' => 'json', 'boost_id' => $boostId], fn($b) => ($b['code'] ?? 1) === 0 && count($b['data']['list'] ?? []) >= 1],
    ['概览含加量包统计段', $CM, 'dashboard', ['opt' => 'json'], fn($b) => isset($b['data']['boost']['use_times']) && isset($b['data']['boost']['use_minutes'])],
];

$pass = 0; $fail = 0;
foreach ($cases as [$name, $ctrl, $method, $params, $check]) {
    [$code, $body] = call($ctrl, $method, $params);
    $ok = $code === 0 && $check($body);
    if ($ok) { $pass++; echo "PASS  $name\n"; }
    else {
        $fail++;
        echo "FAIL  $name  code=$code  " . substr(json_encode($body, JSON_UNESCAPED_UNICODE), 0, 160) . "\n";
    }
}
echo "\n=== {$pass} pass / {$fail} fail ===\n";
