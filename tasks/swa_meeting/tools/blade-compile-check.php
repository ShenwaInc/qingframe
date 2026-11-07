<?php
/**
 * Blade 模板编译校验
 *
 * 目的：在部署前发现「Blade 编译期就会挂」或「编译后结构明显损坏」的模板，
 * 避免 SM-008 那类“页面整片空白/黑屏、但后端无报错”的事故。
 *
 * 只做编译，不执行、不渲染（不需要数据库/路由/登录态）。
 *
 * 用法：php tasks/swa_meeting/tools/blade-compile-check.php addons/swa_meeting/views/site/console
 */

require __DIR__ . '/../../../vendor/autoload.php';

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;

$target = $argv[1] ?? null;
if (!$target) {
    fwrite(STDERR, "用法: php blade-compile-check.php <目录或文件>\n");
    exit(2);
}

$files = [];
if (is_dir($target)) {
    foreach (glob(rtrim($target, '/') . '/*.blade.php') as $f) {
        $files[] = $f;
    }
    sort($files);
} else {
    $files[] = $target;
}

if (!$files) {
    fwrite(STDERR, "没有找到 .blade.php 文件: {$target}\n");
    exit(2);
}

$fs = new Filesystem();
$compiler = new BladeCompiler($fs, sys_get_temp_dir() . '/blade-check-' . getmypid());

$pass = 0;
$fail = 0;
$warn = 0;

/**
 * 编译后自检：找出编译产物里的可疑痕迹
 */
function inspect(string $compiled, string $source): array
{
    $issues = [];

    // 1. 编译失败时 Blade 会原样保留 @if/@endif/@foreach 等指令
    if (preg_match_all('/@(if|elseif|else|endif|foreach|endforeach|for|endfor|while|endwhile|php|endphp|isset|endisset|empty|endempty)\b/', $compiled, $m)) {
        $issues[] = '残留未编译的 Blade 指令: ' . implode(', ', array_unique($m[0]));
    }

    // 2. 未闭括号的 echo（{!! ... !!} 或 {{ ... }} 被截断）
    if (substr_count($compiled, '<?php echo') !== substr_count($compiled, '?>') - substr_count($compiled, '<?php') + substr_count($compiled, '<?php')) {
        // 粗略统计：echo 数量不应显著超过结束标签数量
        $echoCount = substr_count($compiled, 'echo ');
        $closeCount = substr_count($compiled, '?>');
        if ($echoCount > $closeCount) {
            $issues[] = "echo($echoCount) 多于 PHP 结束标签($closeCount)，可能有截断";
        }
    }

    // 3. PHP 语法层面校验：把编译产物丢给 php -l（最硬核的检查）
    $tmp = tempnam(sys_get_temp_dir(), 'bcheck');
    file_put_contents($tmp, $compiled);
    $out = [];
    $rc = 0;
    exec('php -l ' . escapeshellarg($tmp) . ' 2>&1', $out, $rc);
    @unlink($tmp);
    if ($rc !== 0) {
        $issues[] = 'PHP 语法错误（编译产物无法解析）: ' . trim(implode(' ', $out));
    }

    // 4. Vue 插值被 Blade 吃掉检测：模板里如果出现大量 Vue 变量名但编译后消失，
    //    说明写了 {{ }} 而本意是 Vue（应改用 v-text）。这里给出提示而非失败。
    $vueEchoLoss = substr_count($source, 'v-text') + substr_count($source, 'v-html');
    if ($vueEchoLoss === 0 && preg_match('/v-(for|if|model|on:|bind:)/', $source)) {
        $issues[] = '含 Vue 指令但未使用 v-text/v-html（若模板用 {{ }} 输出 Vue 变量会被 Blade 吃掉）';
    }

    return $issues;
}

/**
 * 源级预检：Vue 事件属性名撞上 Blade 内置指令
 *
 * 事故案例（SM-010）：模板里写 <img @error="onAvatarError">，
 * @error 是 Laravel 内置 Blade 指令，会被编译成 if ($__bag->has(...)) : ，
 * 缺 @enderror 就变成「未闭合的 IF」→ 整个编译产物 PHP 语法错误。
 * 同类还有 @disabled/@checked/@selected 等。必须写成 v-on:error 才安全。
 */
function preflightDirectiveConflict(string $source, string $file): array
{
    static $reserved = [
        'error', 'disabled', 'checked', 'selected', 'required', 'readonly',
        'class', 'json', 'props', 'aware', 'env', 'auth', 'guest', 'can',
        'cannot', 'canany', 'choice', 'lang', 'once', 'push', 'stack',
        'prepend', 'component', 'slot', 'php', 'method', 'csrf', 'dd', 'dump',
        'each', 'isset', 'empty', 'unless', 'extends', 'include',
    ];
    $issues = [];
    foreach ($reserved as $name) {
        // 匹配 @name="  （即被当作 HTML 属性 / Vue 事件使用），但排除 v-on:name
        if (preg_match_all('/(?<!v-on:)(?<![\w:-])@' . preg_quote($name, '/') . '\s*=/', $source, $m)) {
            $issues[] = "属性名 @{$name} 是 Blade 内置指令（会被编译成 PHP），Vue 事件请改写为 v-on:{$name}";
        }
    }
    return $issues;
}

echo "Blade 编译校验: {$target}\n";
echo str_repeat('─', 70) . "\n";

foreach ($files as $file) {
    $name = basename($file);
    try {
        $source = $fs->get($file);

        // 先做源级预检：指令冲突给出可执行的修改建议
        $conflicts = preflightDirectiveConflict($source, $file);
        if ($conflicts) {
            echo "✗ {$name}\n";
            foreach ($conflicts as $c) {
                echo "    - {$c}\n";
            }
            $fail++;
            continue;
        }

        $compiled = $compiler->compileString($source);

        if (trim($compiled) === '') {
            echo "✗ {$name}\n    编译产物为空（模板整片失效，页面会空白）\n";
            $fail++;
            continue;
        }

        $issues = inspect($compiled, $source);
        $hardIssues = array_values(array_filter($issues, function ($s) {
            return strpos($s, '含 Vue 指令但未使用') === false;
        }));

        if ($hardIssues) {
            echo "✗ {$name}\n";
            foreach ($hardIssues as $i) {
                echo "    - {$i}\n";
            }
            $fail++;
        } else {
            $softIssues = array_diff($issues, $hardIssues);
            if ($softIssues) {
                echo "⚠ {$name}  (编译通过, " . strlen($compiled) . " 字节)\n";
                foreach ($softIssues as $i) {
                    echo "    - {$i}\n";
                }
                $warn++;
            } else {
                echo "✓ {$name}  (" . strlen($compiled) . " 字节)\n";
                $pass++;
            }
        }
    } catch (Throwable $e) {
        echo "✗ {$name}\n    " . get_class($e) . ': ' . $e->getMessage() . "\n";
        $fail++;
    }
}

echo str_repeat('─', 70) . "\n";
echo "结果: {$pass} 通过 / {$warn} 警告 / {$fail} 失败\n";
exit($fail > 0 ? 1 : 0);
