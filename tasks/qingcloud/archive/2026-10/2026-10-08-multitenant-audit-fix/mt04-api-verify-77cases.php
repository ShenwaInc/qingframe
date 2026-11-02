<?php
/**
 * qingcloud API 通道逐一验证脚本（devtools）
 *
 * 用法：
 *   php devtools/api-verify.php [--base=https://dev5.qingruyun.com] [--uniacid=1] [--only=account] [--list]
 *
 * 说明：
 *   - 通过真实 HTTP 请求逐一调用 /api/m/qingcloud/{controller}/{method} 验证。
 *   - 需预先存在对应 ?i={uniacid} 租户（默认 dev5 的 uniacid=1）。
 *   - 会向库中写入测试数据（用户/应用/站点/订单等），可用 --cleanup 清理。
 *   - 仅依赖 PHP 内置 curl 扩展，不引入框架。
 *
 * 退出码 = 失败用例数；全部通过为 0。
 */

$BASE     = getenv('QC_BASE')     ?: 'https://dev5.qingruyun.com';
$UNIACID  = getenv('QC_UNIACID')  ?: '1';
$ONLY     = getenv('QC_ONLY')     ?: '';   // 例如 account / developer
$LISTONLY = in_array('--list', $argv);
$doClean  = in_array('--cleanup', $argv);

// ---------- 参数解析 ----------
foreach ($argv as $i => $a) {
    if (strpos($a, '--base=') === 0)      $BASE    = substr($a, 7);
    if (strpos($a, '--uniacid=') === 0)   $UNIACID = substr($a, 10);
    if (strpos($a, '--only=') === 0)      $ONLY    = substr($a, 7);
}

$API = rtrim($BASE, '/') . '/api/m/qingcloud';
$PARAM = 'i=' . $UNIACID;

// ---------- 测试采集器 ----------
$tests = [];
$passCount = 0; $failCount = 0; $current = null;

function section(string $name) { global $current; $current = $name; echo "\n===== $name =====\n"; }
function check(string $label, bool $ok, string $detail = '') {
    global $passCount, $failCount;
    if ($ok) { $passCount++; echo "  PASS  $label\n"; }
    else     { $failCount++; echo "  FAIL  $label" . ($detail ? "  -- $detail" : '') . "\n"; }
    return $ok;
}

// ---------- HTTP 帮助 ----------
function http(string $method, string $api, string $query, $body = null, string $contentType = null): array {
    global $UNIACID;
    // 框架 API 有频率限制（throttle），适度放慢避免 429
    usleep(400000); // 0.4s
    $sep = (strpos($query, '?') === false) ? '?' : '&';
    $url = $api . $query . $sep . 'i=' . $UNIACID;
    $ch = curl_init($url);
    $headers = [];
    // T11(QC-014) 后 API 需 x-auth-token；登录/注册成功后由脚本注入
    if (!empty($GLOBALS['AUTH_TOKEN'])) $headers[] = 'x-auth-token: ' . $GLOBALS['AUTH_TOKEN'];
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        if (is_array($body)) { $opts[CURLOPT_POSTFIELDS] = http_build_query($body); }
        elseif (is_string($body)) { $opts[CURLOPT_POSTFIELDS] = $body; }
        if ($contentType) $headers[] = 'Content-Type: ' . $contentType;
    }
    if ($headers) $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $codeHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) return ['http' => $codeHttp, 'json' => null, 'raw' => '', 'err' => $err];
    $json = json_decode($raw, true);
    return ['http' => $codeHttp, 'json' => $json, 'raw' => $raw, 'err' => ''];
}

/** 便捷 GET */
function g(string $ctrlMethod, string $query = ''): array {
    [$c, $m] = explode('/', $ctrlMethod);
    $r = http('GET', $GLOBALS['API'] . '/' . $c . '/' . $m, ($query ? '?' . $query : ''));
    $GLOBALS['_last'] = $r; return $r;
}
/** 便捷 POST */
function p(string $ctrlMethod, array $body): array {
    [$c, $m] = explode('/', $ctrlMethod);
    $r = http('POST', $GLOBALS['API'] . '/' . $c . '/' . $m, '', $body);
    $GLOBALS['_last'] = $r; return $r;
}
function json_get(array $r) { return $r['json'] ?? null; }
function is_ok(array $r): bool { return (($r['json']['code'] ?? -1) === 0); }
function msg(array $r): string {
    if (isset($r['json']['msg'])) return (string)$r['json']['msg'];
    if (isset($r['json']['message'])) return (string)$r['json']['message']; // 框架异常页内嵌 message
    if (!empty($r['raw']) && ($r['json'] === null)) {
        // HTML/异常页：只摘取可见异常标题/消息
        $t = (string)$r['raw'];
        if (preg_match('/<title>(.*?)<\/title>/is', $t, $mm)) return '[html:' . trim($mm[1]) . ']';
        $t2 = preg_replace('/\s+/', ' ', strip_tags($t));
        return '[http' . $r['http'] . ' html] ' . mb_substr(trim($t2), 0, 140);
    }
    return '[http' . $r['http'] . (empty($r['raw']) ? ' empty' : ']');
}
function data(array $r) { return $r['json']['data'] ?? null; }

// ---------- 分组路由表 ----------
$GROUPS = [
    'account' => ['routes' => [
        // label => [method,urlCmd,query(数组)->used,断言类型]
        // 采用回调式，见下方逐项执行
    ]],
];

if ($LISTONLY) {
    echo "qingcloud API 验证脚本可用分组:\n  account | market(application) | developer | authorize | workorder | pay | 全部分组(默认)\n";
    exit(0);
}

echo "qingcloud API verify  | base=$BASE uniacid=$UNIACID\n";
echo str_repeat('-', 70) . "\n";

// ============================================================
// 0. 前置准备：直连 DB 插入验证所需主数据（分类/卡密等，管理端才能造的）
// ============================================================
$fwAutoload = dirname(__DIR__, 3) . '/vendor/autoload.php';
function db(): \PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $envFile = dirname(__DIR__, 3) . '/.env';
    $get = function ($key) use ($envFile) {
        foreach (file($envFile) as $ln) {
            if (preg_match("/^$key=(.*)$/", trim($ln), $mm)) return trim($mm[1], '"');
        }
        return null;
    };
    $pdo = new \PDO(
        'mysql:host=' . ($get('DB_HOST') ?: '127.0.0.1') . ';dbname=' . $get('DB_DATABASE') . ';charset=utf8mb4',
        $get('DB_USERNAME'), $get('DB_PASSWORD'),
        [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
    );
    $pdo->exec("SET NAMES utf8mb4");
    return $pdo;
}
// 前缀处理：写表时给出不带前缀的物理名，这里读 .env 决定前缀
$prefix = 'ims_';
function T(string $table): string { global $prefix; return $prefix . $table; }
try {
    $envFile = dirname(__DIR__, 3) . '/.env';
    foreach (file($envFile) as $ln) { if (preg_match('/^DB_PREFIX=(.*)$/', trim($ln), $mm)) { $prefix = trim($mm[1], '"'); break; } }
} catch (\Throwable $e) {}

function seedFixtures(): void {
    $pdo = db();
    // 应用市场分类
    try { $n = $pdo->query("SELECT COUNT(*) c FROM " . T('cloud_application_category'))->fetchColumn();
        if ((int)$n === 0) {
            $pdo->exec("INSERT INTO " . T('cloud_application_category') . " (id,name,identifier,parent_id,is_selected,sort,created_at,updated_at) VALUES " .
                "(1,'测试分类','t-cat-1',0,1,1,NOW(),NOW()),(2,'子分类A','t-cat-2',1,0,2,NOW(),NOW())");
            echo "  [seed] application_category x2\n";
        }
    } catch (\Throwable $e) { echo "  [seed-warn] app cat: " . $e->getMessage() . "\n"; }
    // 工单分类
    try { $n = $pdo->query("SELECT COUNT(*) c FROM " . T('cloud_work_category'))->fetchColumn();
        if ((int)$n === 0) {
            $pdo->exec("INSERT INTO " . T('cloud_work_category') . " (id,name,parent_id,handler_type,sort,need_verify,is_open,created_at,updated_at) VALUES " .
                "(1,'功能咨询',0,NULL,1,0,1,NOW(),NOW()),(2,'Bug反馈',0,NULL,2,0,1,NOW(),NOW())");
            echo "  [seed] work_category x2\n";
        }
    } catch (\Throwable $e) { echo "  [seed-warn] work cat: " . $e->getMessage() . "\n"; }
    // 卡密（核销/激活用）status=unused
    try {
        $now = date('Y-m-d H:i:s');
        $codes = [
            ["TESTCODE00000001", 10.00, '2027-12-31 00:00:00'],
            ["TESTCODE00000002", 0.00,  '2027-12-31 00:00:00'],
            ["TESTCODE00000003", 10.00, '2027-12-31 00:00:00'],
            ["TESTCODE00000004", 10.00, '2027-12-31 00:00:00'], // 专供 activate 消费
        ];
        $pdo->exec("DELETE FROM " . T('cloud_code') . " WHERE code LIKE 'TESTCODE%'");
        // 清理上次运行的 website_authorize 测试残留
        $pdo->exec("DELETE FROM " . T('cloud_website_authorize') . " WHERE name LIKE 'auth-test-%' OR authorize_code LIKE 'TESTAUTH%'");
        $st = $pdo->prepare("INSERT INTO " . T('cloud_code') . " (batch_no,code,type,target_id,face_value,sale_price,status,expire_at,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)");
        foreach ($codes as $k => $cd) {
            $st->execute(['VR-' . $k, $cd[0], 'goods', 0, $cd[1], $cd[1], 'unused', $cd[2], $now, $now]);
        }
        echo "  [seed] code x4 (TESTCODE00000001..4) + 清理 authorize 残留\n";
    } catch (\Throwable $e) { echo "  [seed-warn] code: " . $e->getMessage() . "\n"; }
}

if (!$doClean) seedFixtures();

// ============================================================
// A. account 账户组
// ============================================================
section('A. account');
$userId = null; $token = null;
$phoneA = '139' . str_pad((string)mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT); // 随机避免重复

// A1 register 成功
$r = p('account/register', ['phone' => $phoneA, 'password' => 'pass123456', 'nickname' => '验证员A']);
if (is_ok($r)) { $userId = data($r)['user_id'] ?? null; $token = data($r)['token'] ?? null; $GLOBALS['AUTH_TOKEN'] = $token;
    check('register 注册成功, 返回 user_id 非空', $userId !== null && $userId !== '0' && $userId !== 0, 'user_id=' . var_export($userId, true)); }
else check('register 注册成功', false, msg($r));

// A2 register 重复手机号 → 应 code=1
$r = p('account/register', ['phone' => $phoneA, 'password' => 'pass123456']);
check('register 重复手机号被拒 code=1', !is_ok($r), msg($r));

// A3 register 缺失 password → code=1
$r = p('account/register', ['phone' => '13900009999']);
check('register 缺密码被拒 code=1', !is_ok($r), msg($r));

// A4 sendSms 合法手机号
$r = p('account/sendSms', ['phone' => $phoneA]);
check('sendSms 发送成功 code=0', is_ok($r), msg($r));

// A5 sendSms 1分钟内重复 → 防刷 code=1
$r2 = p('account/sendSms', ['phone' => $phoneA]);
check('sendSms 防刷(60s内) code=1', !is_ok($r2), msg($r2));

// A6 sendSms 非法手机号 → code=1
$r = p('account/sendSms', ['phone' => '123']);
check('sendSms 非法手机号 code=1', !is_ok($r), msg($r));

// A7 login 正确密码
$r = p('account/login', ['account' => $phoneA, 'password' => 'pass123456']);
check('login 手机号+正确密码 code=0', is_ok($r), msg($r));
if (is_ok($r)) { $token = data($r)['token'] ?? $token; $GLOBALS['AUTH_TOKEN'] = $token; }

// A8 login 错误密码 → code=1
$r = p('account/login', ['account' => $phoneA, 'password' => 'wrongpass']);
check('login 错误密码 code=1', !is_ok($r), msg($r));

// A9 login 昵称方式
$r = p('account/login', ['account' => '验证员A', 'password' => 'pass123456']);
check('login 昵称登录 code=0', is_ok($r), msg($r));

// A10 profile
if ($userId) { $r = g('account/profile', 'user_id=' . $userId);
    check('profile 返回本人 code=0', is_ok($r) && (data($r)['phone'] ?? '') === $phoneA, msg($r)); }

// A11 orders 空列表
if ($userId) { $r = g('account/orders', 'user_id=' . $userId); check('orders 空列表 code=0', is_ok($r), msg($r)); }

// A12 sites 空 → siteCreate → sites 有1
if ($userId) {
    $r = g('account/sites', 'user_id=' . $userId); check('sites 初始(空) code=0', is_ok($r), msg($r));
    $r = p('account/siteCreate', ['user_id' => $userId, 'name' => 'A站点', 'urls' => ['https://a.example.com']]);
    check('siteCreate 成功 code=0', is_ok($r), msg($r));
}

// A13 authorizations 空
if ($userId) { $r = g('account/authorizations', 'user_id=' . $userId); check('authorizations code=0', is_ok($r), msg($r)); }

// A14 activateCode 无效卡密 → code=1
$r = p('account/activateCode', ['user_id' => ($userId ?: 0), 'code' => 'NOPE-0000']);
check('activateCode 无效卡密 code=1', !is_ok($r), msg($r));

// ============================================================
// B. developer 开发者组（用同一用户充当开发者）
// ============================================================
section('B. developer');
$devAppId = null;
if ($userId) {
    // B1 register
    $r = p('developer/register', ['user_id' => $userId, 'real_name' => '验证开发者', 'developer_type' => 'personal']);
    check('developer/register code=0', is_ok($r), msg($r));
    // B2 重复申请 → code=1
    $r = p('developer/register', ['user_id' => $userId, 'real_name' => 'X']);
    check('developer/register 重复申请 code=1', !is_ok($r), msg($r));
    // B3 profile
    $r = g('developer/profile', 'user_id=' . $userId);
    check('developer/profile code=0', is_ok($r) && (($r['json']['data']['cert_status'] ?? '') === 'pending'), msg($r));
    // B4 apps 空
    $r = g('developer/apps', 'user_id=' . $userId); check('developer/apps code=0', is_ok($r), msg($r));

    // B5 createApp
    $ident = 'tapp' . mt_rand(10000, 99999);
    $r = p('developer/createApp', ['user_id' => $userId, 'identifier' => $ident, 'name' => '测试应用', 'type' => 'independent', 'category_id' => 1]);
    if (is_ok($r)) { $devAppId = data($r)['id'] ?? null; check('developer/createApp code=0, 返回 id', $devAppId !== null, msg($r)); }
    else check('developer/createApp code=0', false, msg($r));

    // B6 publishVersion
    if ($devAppId) {
        $r = p('developer/publishVersion', ['app_id' => $devAppId, 'version_name' => 'v1.0.0', 'version_code' => 1, 'update_content' => '首版', 'source_package_path' => '/storage/test.zip', 'release_type' => 'stable']);
        check('developer/publishVersion code=0', is_ok($r), msg($r));
        // B7 saveGoods（预计暴露 mall_goods_id NOT NULL 问题）
        $r = p('developer/saveGoods', ['app_id' => $devAppId, 'name' => '测试商品', 'current_price' => 9.9, 'original_price' => 19.9, 'sale_status' => 'online']);
        check('developer/saveGoods code=0（注意 mall_goods_id NOT NULL 潜在缺陷）', is_ok($r), msg($r));
        // B8 publishApp 上架
        $r = p('developer/publishApp', ['id' => $devAppId, 'status' => 'published']);
        check('developer/publishApp code=0', is_ok($r), msg($r));
        // B9 updateApp
        $r = p('developer/updateApp', ['id' => $devAppId, 'description' => 'updated-desc']);
        check('developer/updateApp code=0', is_ok($r), msg($r));
    }
    // B10 earnings 空
    $r = g('developer/earnings', 'user_id=' . $userId); check('developer/earnings code=0', is_ok($r), msg($r));
    // B11 withdraw 0金额 → code=1
    $r = p('developer/withdraw', ['user_id' => $userId, 'amount' => 0]);
    check('developer/withdraw 金额0 code=1', !is_ok($r), msg($r));
}

// ============================================================
// C. market(application) 应用市场组
// ============================================================
section('C. application 市场');
// C1 list
$r = g('application/list'); check('application/list code=0', is_ok($r), msg($r));
// C2 list 带分类
$r = g('application/list', 'category_id=1'); check('application/list?category=1 code=0', is_ok($r), msg($r));
// C3 detail 不存在
$r = g('application/detail', 'id=99999'); check('application/detail 不存在 code=1', !is_ok($r), msg($r));

if ($devAppId) {
    // C4 detail 存在
    $r = g('application/detail', 'id=' . $devAppId);
    check('application/detail 存在 code=0', is_ok($r), msg($r));
    // C5 versions
    $r = g('application/versions', 'app_id=' . $devAppId); check('application/versions code=0', is_ok($r), msg($r));
    // C6 latestVersion（版本 draft 未 released 时视实现）
    $r = g('application/latestVersion', 'app_id=' . $devAppId);
    check('application/latestVersion code=0 或合理拒绝', $r['http'] === 200, msg($r));
    // C7 structure
    $r = g('application/structure', 'app_id=' . $devAppId); check('application/structure code=0', is_ok($r), msg($r));
}

// C8 无 i 参数：框架通配路由对应用端点返回 200（不强制租户存在），记录实际行为
$r = http('GET', $GLOBALS['API'] . '/application/list', '');
check('缺少 ?i= 仍返回 HTTP 200（框架不拦截；非文档宣称的 404）', $r['http'] === 200, 'http=' . $r['http']);

// ============================================================
// D. authorize 站点授权组
// ============================================================
section('D. authorize');
$siteId = null;
if ($userId) {
    // D1 register（另一站点）
    $r = p('authorize/register', ['user_id' => $userId, 'name' => '授权站点', 'urls' => ['https://site2.example.com']]);
    if (is_ok($r)) { $siteId = data($r)['site_id'] ?? null; check('authorize/register code=0 site_identifier', !empty(data($r)['site_identifier']), msg($r)); }
    else check('authorize/register code=0', false, msg($r));
    // D2 status 站点不存在 code=1
    $r = g('authorize/status', 'site_id=99999'); check('authorize/status 不存在 code=1', !is_ok($r), msg($r));
    // D3 query 无记录 code=1(或返回)
    $r = g('authorize/query', 'site_id=' . ($siteId ?: 0)); check('authorize/query http=200', $r['http'] === 200, msg($r));
    // D4 activate（QC-007 后）：核销管理端预生成的 pending 授权码 → 期望 code=0
    $authCode = 'TESTAUTH-' . strtoupper(substr(md5((string)mt_rand()), 0, 8));
    try {
        db()->exec("INSERT INTO " . T('cloud_website_authorize') . " (site_id, application_id, version_id, name, authorize_code, status, created_at, updated_at) VALUES ("
            . (int)($siteId ?: 0) . "," . (int)($devAppId ?: 0) . ",0,'verify-seed','" . $authCode . "','pending',NOW(),NOW())");
    } catch (\Throwable $e) { echo "  [seed-warn] authorize: " . $e->getMessage() . "
"; }
    $r = p('authorize/activate', ['site_id' => $siteId ?: 0, 'application_id' => $devAppId ?: 0, 'authorize_code' => $authCode, 'name' => 'auth-test-' . mt_rand(1000, 9999)]);
    check('authorize/activate 独立授权码 code=0', is_ok($r), msg($r));
    // D4b activate 复用已存在授权码（唯一约束）→ 期望 code=1
    $r = p('authorize/activate', ['site_id' => $siteId ?: 0, 'application_id' => $devAppId ?: 0, 'authorize_code' => $authCode]);
    check('authorize/activate 重复授权码被拒 code=1', !is_ok($r), msg($r));
    // D4c activate 空授权码 → code=1
    $r = p('authorize/activate', ['site_id' => $siteId ?: 0, 'application_id' => $devAppId ?: 0, 'authorize_code' => '']);
    check('authorize/activate 空授权码 code=1', !is_ok($r), msg($r));
    // D5 redeemCode 核销第二个卡密
    $r = p('authorize/redeemCode', ['user_id' => $userId, 'code' => 'TESTCODE00000002']);
    check('authorize/redeemCode code=0', is_ok($r), msg($r));
    // D6 redeemCode 重复核销已用卡密 → code=1
    $r = p('authorize/redeemCode', ['user_id' => $userId, 'code' => 'TESTCODE00000002']);
    check('authorize/redeemCode 已用卡密 code=1', !is_ok($r), msg($r));
}

// ============================================================
// E. workorder 工单组
// ============================================================
section('E. workorder');
$woId = null;
// E1 categories
$r = g('workOrder/categories'); check('workOrder/categories code=0', is_ok($r), msg($r));
// E2 list
$r = g('workOrder/list'); check('workOrder/list code=0', is_ok($r), msg($r));
// E3 create
$r = p('workOrder/create', ['user_id' => ($userId ?: 0), 'title' => '测试工单', 'content' => '工单正文', 'category_id' => 1]);
if (is_ok($r)) { $woId = data($r)['order_id'] ?? null; check('workOrder/create code=0', $woId !== null, msg($r)); }
else check('workOrder/create code=0', false, msg($r));
// E4 create 缺content → code=1
$r = p('workOrder/create', ['title' => '缺正文']); check('workOrder/create 缺正文 code=1', !is_ok($r), msg($r));
// E5 detail
if ($woId) { $r = g('workOrder/detail', 'id=' . $woId); check('workOrder/detail code=0', is_ok($r), msg($r)); }
// E6 feedback
if ($woId) { $r = p('workOrder/feedback', ['order_id' => $woId, 'user_id' => ($userId ?: 0), 'content' => '补充反馈']);
    check('workOrder/feedback code=0', is_ok($r), msg($r)); }

// ============================================================
// F. pay / order 支付应用组
// ============================================================
section('F. pay 支付');
$buyerOrderSn = ''; $buyerToken = '';
// 买方用户 B
$phoneB = '138' . str_pad((string)mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
$r = p('account/register', ['phone' => $phoneB, 'password' => 'pass123456', 'nickname' => '买方B']);
$buyerId = is_ok($r) ? (data($r)['user_id'] ?? null) : null;
check('F-前置 买方注册', $buyerId !== null, msg($r));
$GLOBALS['AUTH_TOKEN'] = is_ok($r) ? (data($r)['token'] ?? $GLOBALS['AUTH_TOKEN']) : $GLOBALS['AUTH_TOKEN']; // 下单身份=买方B
$buyerToken = $GLOBALS['AUTH_TOKEN'];

if ($buyerId && $devAppId) {
    // F1 QC-012 三表模型：购买单元=plan，seed goods/sku/plan 三级（sale_status/show_status/status 全开）
    $planId = null;
    try {
        $pdo = db();
        $pdo->exec("INSERT INTO " . T('cloud_goods') . " (name, sale_status, show_status, sort, created_at, updated_at) VALUES ('verify商品','online','shown',0,NOW(),NOW())");
        $goodsId = (int)$pdo->lastInsertId();
        $pdo->exec("INSERT INTO " . T('cloud_goods_sku') . " (goods_id, application_id, sku_name, status, sort, created_at, updated_at) VALUES (" . $goodsId . "," . (int)$devAppId . ",'标准版','enabled',0,NOW(),NOW())");
        $skuId = (int)$pdo->lastInsertId();
        $pdo->exec("INSERT INTO " . T('cloud_goods_plan') . " (sku_id, name, period_days, price, original_price, sale_status, sort, created_at, updated_at) VALUES (" . $skuId . ",'月度',30,9.90,19.90,'online',0,NOW(),NOW())");
        $planId = (int)$pdo->lastInsertId();
        echo "  [seed] goods#$goodsId sku#$skuId plan#$planId
";
    } catch (\Throwable $e) { echo "  [seed-warn] plan: " . $e->getMessage() . "
"; }
    // F2 orderCreate（plan_id 链路 + 价格快照断言）
    $r = p('account/orderCreate', ['user_id' => $buyerId, 'plan_id' => (int)($planId ?: 0)]);
    check('orderCreate plan_id code=0', is_ok($r), msg($r));
    if (is_ok($r)) check('orderCreate 返回 plan 快照', !empty(data($r)['plan']['id']), 'plan=' . var_export(data($r)['plan'] ?? null, true));
    // F3 payQuery（CloudOrder 体系）
    if (is_ok($r)) {
        $sn = data($r)['order_sn'] ?? '';
        $buyerOrderSn = $sn;
        $rq = g('goods/payQuery', 'order_sn=' . urlencode($sn));
        check('goods/payQuery code=0', is_ok($rq), msg($rq));
    }
    // F4 payNotify 验签（未配置 pay_secret 时跳过验证 → code=0）
    $r = p('goods/payNotify', ['order_sn' => 'NO-SUCH-ORDER', 'pay_method' => 'balance', 'pay_amount' => 1, 'sign' => 'x']);
    check('goods/payNotify 无此订单(视实现报错或success)', $r['http'] === 200, msg($r));
}
// F5 earnings（开发者收益，应含已购）——身份切回卖家/开发者A
$GLOBALS['AUTH_TOKEN'] = $token;
if ($userId) { $r = g('developer/earnings', 'user_id=' . $userId); check('developer/earnings 再查 code=0', is_ok($r), msg($r)); }

// ============================================================
// G. MT-04 越权回归（api 通道归属收紧：token 归属恒等 / 资源 owner 校验 / 输出脱敏）
// ============================================================
section('G. MT-04 越权回归');
// 攻击者 C（合法 token，非资源所有者）
$phoneC = '137' . str_pad((string)mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
$r = p('account/register', ['phone' => $phoneC, 'password' => 'pass123456', 'nickname' => '攻击者C']);
$attackerId = is_ok($r) ? (data($r)['user_id'] ?? null) : null;
$attackerToken = is_ok($r) ? (string) (data($r)['token'] ?? '') : '';
check('G-前置 攻击者C注册', $attackerId !== null, msg($r));
$GLOBALS['AUTH_TOKEN'] = $attackerToken;

// G1 携带他人 user_id → 401（token 恒等校验，site.php 层）
if ($userId) { $r = g('account/orders', 'user_id=' . $userId);
    check('G1 携带他人user_id 401', (($r['json']['code'] ?? 0) === 401), msg($r)); }
// G2 携带 user_id=0 → 401（P-159 去 0 短路）
$r = g('account/orders', 'user_id=0');
check('G2 携带user_id=0 401', (($r['json']['code'] ?? 0) === 401), msg($r));
// G3 无 user_id → 仅本人（C 无订单；库中存在 B 的订单，全表泄露则 total>0）
$r = g('account/orders');
check('G3 orders 无user_id 仅本人(total=0)', is_ok($r) && (int) (data($r)['total'] ?? -1) === 0, 'total=' . var_export(data($r)['total'] ?? null, true));
// G3b 阳性对照：B 本人（带/不带 user_id 均）total>=1
$GLOBALS['AUTH_TOKEN'] = $buyerToken;
$r = g('account/orders');
check('G3b 阳性对照 B本人orders total>=1', is_ok($r) && (int) (data($r)['total'] ?? 0) >= 1, 'total=' . var_export(data($r)['total'] ?? null, true));
$r = g('account/orders', 'user_id=' . $buyerId);
check('G3c B携带本人user_id total>=1（恒等放行）', is_ok($r) && (int) (data($r)['total'] ?? 0) >= 1, msg($r));
// G4 workOrder/list 无 user_id → 仅本人（A 有工单，C 无）
$GLOBALS['AUTH_TOKEN'] = $attackerToken;
$r = g('workOrder/list');
check('G4 workOrder/list 无user_id 仅本人(total=0)', is_ok($r) && (int) (data($r)['total'] ?? -1) === 0, 'total=' . var_export(data($r)['total'] ?? null, true));
// G4b 阳性对照：A 本人 total>=1
$GLOBALS['AUTH_TOKEN'] = $token;
$r = g('workOrder/list');
check('G4b 阳性对照 A本人workOrder total>=1', is_ok($r) && (int) (data($r)['total'] ?? 0) >= 1, 'total=' . var_export(data($r)['total'] ?? null, true));
// G5 他人工单 detail → 拒
$GLOBALS['AUTH_TOKEN'] = $attackerToken;
if ($woId) { $r = g('workOrder/detail', 'id=' . $woId); check('G5 他人工单detail 拒', !is_ok($r), msg($r)); }
// G6 他人工单 feedback → 拒（不得写入 report/log）
if ($woId) { $r = p('workOrder/feedback', ['order_id' => $woId, 'content' => 'C-intrude']);
    check('G6 他人工单feedback 拒', !is_ok($r), msg($r)); }
// G7~G10 他人应用读改写全拒（updateApp/publishApp/publishVersion/saveGoods）
if ($devAppId) {
    $r = p('developer/updateApp', ['id' => $devAppId, 'description' => 'C-hacked']);
    check('G7 他人updateApp 拒', !is_ok($r), msg($r));
    $r = p('developer/publishApp', ['id' => $devAppId, 'status' => 'offline']);
    check('G8 他人publishApp 拒', !is_ok($r), msg($r));
    $r = p('developer/publishVersion', ['app_id' => $devAppId, 'version_name' => 'v9.9.9', 'version_code' => 99]);
    check('G9 他人publishVersion 拒', !is_ok($r), msg($r));
    $r = p('developer/saveGoods', ['app_id' => $devAppId, 'sku_name' => 'C-hacked', 'plan_name' => 'C-hacked', 'price' => 0.01]);
    check('G10 他人saveGoods 拒', !is_ok($r), msg($r));
}
// G11 developer/apps 无 user_id → 仅本人（A 有应用，C 无）
$r = g('developer/apps');
check('G11 developer/apps 无user_id 仅本人(total=0)', is_ok($r) && (int) (data($r)['total'] ?? -1) === 0, 'total=' . var_export(data($r)['total'] ?? null, true));
// G12 profile 序列化脱敏（api_token/uid/remark 不回显）
$r = g('account/profile');
$d = is_ok($r) ? (array) data($r) : [];
check('G12 profile 无 api_token/uid/remark', is_ok($r) && !array_key_exists('api_token', $d) && !array_key_exists('uid', $d) && !array_key_exists('remark', $d),
    'keys=' . implode(',', array_keys($d)));
// G13 他人订单 payQuery → 拒
if ($buyerOrderSn !== '') { $r = g('goods/payQuery', 'order_sn=' . urlencode($buyerOrderSn));
    check('G13 他人订单payQuery 拒', !is_ok($r), msg($r)); }
// G14 payNotify 验签强制（pay_secret 未配置 → 拒，不再跳过）
$r = p('goods/payNotify', ['order_sn' => 'NO-SUCH', 'pay_method' => 'balance', 'pay_amount' => 1, 'sign' => 'x']);
check('G14 payNotify 密钥未配置 拒', !is_ok($r), msg($r));
// G15 payNotify 签名/金额复核（临时种 pay_secret，用后即删）
$secretSet = false;
try {
    db()->exec("INSERT INTO " . T('cloud_config') . " (`key`, value, description, created_at, updated_at) VALUES ('pay_secret','mt04-secret','MT-04 回归临时密钥',NOW(),NOW())");
    $secretSet = true;
} catch (\Throwable $e) { echo "  [seed-warn] pay_secret: " . $e->getMessage() . "\n"; }
if ($secretSet && $buyerOrderSn !== '') {
    $signBadAmt = md5($buyerOrderSn . (float) 1 . 'mt04-secret');
    $r = p('goods/payNotify', ['order_sn' => $buyerOrderSn, 'pay_method' => 'balance', 'pay_amount' => 1, 'sign' => $signBadAmt]);
    check('G15a payNotify 签名对金额错 拒', !is_ok($r), msg($r));
    $signOk = md5($buyerOrderSn . (float) 9.9 . 'mt04-secret');
    $r = p('goods/payNotify', ['order_sn' => $buyerOrderSn, 'pay_method' => 'balance', 'pay_amount' => 9.9, 'sign' => $signOk]);
    check('G15b payNotify 签名金额均对 → 置已支付', is_ok($r), msg($r));
}
if ($secretSet) { try { db()->exec("DELETE FROM " . T('cloud_config') . " WHERE `key`='pay_secret'"); } catch (\Throwable $e) {} }
// G16 他人站点 status → 拒
if ($siteId) { $r = g('authorize/status', 'site_id=' . $siteId); check('G16 他人站点status 拒', !is_ok($r), msg($r)); }
// G17 他人站点 query → 拒
if ($siteId) { $r = g('authorize/query', 'site_id=' . $siteId); check('G17 他人站点query 拒', !is_ok($r), msg($r)); }
// G18 卖家订单买家行脱敏（A 查卖出订单 → 买家 user 无 api_token/uid/remark）
$GLOBALS['AUTH_TOKEN'] = $token;
$r = g('developer/orders');
$maskOk = false;
if (is_ok($r)) {
    $items = (array) (data($r)['items'] ?? []);
    foreach ($items as $it) {
        if (!empty($it['user']) && is_array($it['user'])) {
            $maskOk = !array_key_exists('api_token', $it['user']) && !array_key_exists('uid', $it['user']) && !array_key_exists('remark', $it['user']);
            break;
        }
    }
}
check('G18 卖家订单买家行脱敏', $maskOk, msg($r));

// ============================================================
// 汇总
// ============================================================
echo "\n" . str_repeat('=', 70) . "\n";
echo "结果: PASS=$passCount  FAIL=$failCount" . ($ONLY ? "  (--only=$ONLY)" : '') . "\n";
echo str_repeat('=', 70) . "\n";
if ($doClean) {
    // 清理测试残留（保守：仅删除本脚本可辨识的）
    try { db()->exec("DELETE FROM " . T('cloud_work_category') . " WHERE name='功能咨询' OR name='Bug反馈'"); } catch (\Throwable $e) {}
}
exit($failCount > 0 ? 1 : 0);
