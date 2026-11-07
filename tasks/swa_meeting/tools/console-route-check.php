<?php
/**
 * 控制台路由白名单校验（SM-010 回归工具）
 *
 * 背景：qingframe 的后台请求不走 doWebXXX 方法，而是
 *   /console/m/{addon}/{segment1}/{segment2}
 *     → app/Http/Controllers/Console/ModuleController::HttpRequest
 *     → site::ConsoleRequest($request, $segment1, $segment2)
 *     → $consoleActions 白名单
 * 因此**新增后台菜单必须同时登记 $consoleActions**，否则访问直接
 * abort(404, 'Method not found in ...')。
 *
 * 本工具校验三件事：
 *   1) site.php 的 $consoleActions 每条目标类/方法真实存在且为 public
 *   2) 布局文件 _layout.blade.php 里出现的每个 wurl('m/{addon}/xxx') 入口
 *      都在白名单里（漏登记会 404）
 *   3) manifest.json 的 permissions 覆盖全部白名单入口（漏登记会导致
 *      角色授权界面看不到该菜单）
 *
 * 用法：
 *   php tasks/swa_meeting/tools/console-route-check.php
 */

$ROOT = dirname(__DIR__, 3);                      // 框架根目录
$ADDON = 'swa_meeting';
$ADDON_DIR = $ROOT . '/addons/' . $ADDON;
$SITE = $ADDON_DIR . '/site.php';
$LAYOUT = $ADDON_DIR . '/views/site/console/_layout.blade.php';
$MANIFEST = $ADDON_DIR . '/manifest.json';

require $ROOT . '/vendor/autoload.php';

echo "控制台路由白名单校验\n" . str_repeat('─', 62) . "\n";

foreach ([$SITE, $LAYOUT, $MANIFEST] as $f) {
    if (!is_file($f)) {
        fwrite(STDERR, "缺少文件: {$f}\n");
        exit(2);
    }
}

$fail = 0;
$warn = 0;

// ── 1. 解析白名单并反射校验 ──
$src = file_get_contents($SITE);
if (!preg_match('/consoleActions\s*=\s*\[(.*?)\];/s', $src, $m)) {
    fwrite(STDERR, "✗ site.php 中找不到 \$consoleActions 白名单\n");
    exit(1);
}
preg_match_all(
    "/'([a-z_]+)'\s*=>\s*\[([A-Za-z\\\\]+)::class,\s*'([a-zA-Z_]+)'\]/",
    $m[1], $rows, PREG_SET_ORDER
);

$whitelist = [];
foreach ($rows as $r) {
    list(, $key, $cls, $method) = $r;
    $short = basename(str_replace('\\', '/', $cls));
    $fqcn  = 'Addons\\' . $ADDON . '\\app\\Controllers\\web\\' . $short;
    $whitelist[$key] = $short . '::' . $method;

    if (!class_exists($fqcn)) {
        echo "✗ {$key}: 类不存在 {$fqcn}\n"; $fail++; continue;
    }
    if (!method_exists($fqcn, $method)) {
        echo "✗ {$key}: 方法不存在 {$short}::{$method}()\n"; $fail++; continue;
    }
    $rm = new ReflectionMethod($fqcn, $method);
    if (!$rm->isPublic()) {
        echo "✗ {$key}: {$short}::{$method}() 非 public\n"; $fail++; continue;
    }
    // 目标方法必须能接受 Request（至少 1 个参数）
    if ($rm->getNumberOfParameters() < 1) {
        echo "✗ {$key}: {$short}::{$method}() 签名不接受 Request 参数\n"; $fail++; continue;
    }
    printf("✓ %-12s → %-26s %s::%s()\n", $key, '', $short, $method);
}

// ── 2. 布局里的菜单入口必须都登记在白名单 ──
$layout = file_get_contents($LAYOUT);
preg_match_all("/wurl\(\s*'m\/" . $ADDON . "\/([a-z_]+)'/", $layout, $lm);
$used = array_values(array_unique($lm[1] ?? []));
foreach ($used as $seg) {
    if (!isset($whitelist[$seg])) {
        echo "✗ 布局菜单入口 '{$seg}' 未登记在 \$consoleActions（访问会 404）\n";
        $fail++;
    }
}
echo "· 布局菜单入口 " . count($used) . " 个，白名单 " . count($whitelist) . " 条\n";

// ── 3. manifest permissions 覆盖白名单入口 ──
$manifest = json_decode(file_get_contents($MANIFEST), true);
if (!is_array($manifest)) {
    echo "✗ manifest.json 不是合法 JSON\n"; $fail++;
} else {
    $perms = [];
    foreach (($manifest['permissions'] ?? []) as $p) {
        if (isset($p['route'])) { $perms[] = strtolower($p['route']); }
    }
    // 权限 route 与 URL 片段不一致的别名（框架「应用设置」用 system_setting）
    $alias = ['setting' => 'system_setting'];
    foreach (array_keys($whitelist) as $seg) {
        // creditpack 是 credit_pack 的兼容别名，不需单独授权
        if ($seg === 'creditpack') { continue; }
        $expect = $alias[$seg] ?? $seg;
        if (!in_array($expect, $perms, true)) {
            echo "· manifest permissions 未声明 '{$expect}'（角色授权界面不会出现该菜单）\n";
            $warn++;
        }
    }
    $ver = $manifest['application']['version'] ?? '?';
    echo "· manifest 版本 {$ver}，permissions " . count($perms) . " 条\n";
}

echo str_repeat('─', 62) . "\n";
if ($fail > 0) {
    echo "结果: {$fail} 项失败" . ($warn ? "，{$warn} 项提示" : '') . "\n";
    exit(1);
}
echo "结果: 全部通过" . ($warn ? "（{$warn} 项提示）" : '') . "\n";
exit(0);
