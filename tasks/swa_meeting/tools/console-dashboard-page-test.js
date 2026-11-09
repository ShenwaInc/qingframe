/**
 * console-dashboard-page-test.js — 概览页行为测试
 *
 * 背景（SM-015 问题 1）：线上趋势图卡片空白。根因是 Tailwind Play CDN 的样式注入
 * 走异步 MutationObserver，Vue $nextTick 里的 echarts.init 早于样式生效 → 容器
 * 0×0 → canvas 永久空白且不会自愈。本测试覆盖：
 *  [A] 数据就绪 + 容器尺寸就绪 → echarts.init + setOption，数据正确
 *  [B] 容器 0 尺寸 → 不立即 init（进入等待），尺寸就绪后完成 init
 *  [C] 近 7 天数据全 0 → 显示空态文案，不 init
 *  [D] echarts 未加载 → 显示红字提示，不 init
 *  [E] 客户端常用入口卡片：3 张卡渲染、复制链接、二维码弹窗（jquery.qrcode 真库，
 *      jsdom 无 canvas 2d → 验证 table 降级渲染路径）
 *
 * 依赖：jsdom（未装时 mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom）
 * 运行：node tasks/swa_meeting/tools/console-dashboard-page-test.js
 */
const fs = require('fs');
const path = require('path');

let JSDOM;
(function () {
    const candidates = ['/tmp/wbtest/node_modules/jsdom', '/tmp/node_modules/jsdom', 'jsdom'];
    for (const c of candidates) {
        try { ({ JSDOM } = require(c)); return; } catch (e) { /* 试下一个 */ }
    }
    throw new Error('未找到 jsdom，请先执行：mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom');
})();

const ROOT = path.resolve(__dirname, '../../..');
const ADDON = path.join(ROOT, 'addons/swa_meeting');
const read = (p) => fs.readFileSync(path.join(ADDON, p), 'utf8');
const readFramework = (p) => fs.readFileSync(path.join(ROOT, p), 'utf8');

let pass = 0, fail = 0;
const ok = (n) => { pass++; console.log('  \u2713 ' + n); };
const no = (n, extra) => { fail++; console.log('  \u2717 ' + n + (extra ? '\n      ' + extra : '')); };
const check = (n, cond, extra) => cond ? ok(n) : no(n, extra);

function renderBlade(blade) {
    const m = blade.match(/@section\('content'\)([\s\S]*?)@endsection/);
    if (!m) throw new Error('未找到 @section(\'content\')');
    return m[1]
        .replace(/\{\{--[\s\S]*?--\}\}/g, '')
        .replace(/\{\{[\s\S]*?\}\}/g, '')
        .replace(/\{!![\s\S]*?!!\}/g, '')
        .replace(/@(php|endphp)\b[^\n]*/g, '');
}

const ENTRIES = [
    { key: 'home', title: '客户端首页', desc: '创建会议 · 会议列表', url: 'https://demo.example.com/app/m/swa_meeting/room?i=1', svg: '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>' },
    { key: 'join', title: '会议号入会', desc: '输入 9 位会议号加入会议', url: 'https://demo.example.com/app/m/swa_meeting/room/join?i=1', svg: '<line x1="4" y1="9" x2="20" y2="9"/>' },
    { key: 'user', title: '个人中心', desc: '历史会议 · 个人资料', url: 'https://demo.example.com/app/m/swa_meeting/user?i=1', svg: '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>' }
];

const html = renderBlade(read('views/site/console/dashboard.blade.php'));

const NORMAL_TREND = [
    { date: '11-03', video: 2, audio: 0 }, { date: '11-04', video: 5, audio: 1 },
    { date: '11-05', video: 8, audio: 2 }, { date: '11-06', video: 3, audio: 1 },
    { date: '11-07', video: 6, audio: 0 }, { date: '11-08', video: 9, audio: 3 },
    { date: '11-09', video: 4, audio: 1 }
];

function statsPayload(trend) {
    return {
        code: 0, data: {
            meeting: { today: 12, active: 1, total: 61, video: 55, audio: 6, trend, recent: [] },
            user: { total: 10, today: 1, active: 10, disabled: 0 },
            order: { total: 0, paid_count: 0, paid_amount: 0, today_count: 0, today_amount: 0 },
            credit: { count: 0, gain: 0, consume: 0 },
            package: { total: 0, active: 0, holding: 0, warn_expire: [], warn_low: [] },
            boost: { total: 2, active: 1, use_times: 6, use_minutes: 3000, today_times: 1 },
            now: Math.floor(Date.now() / 1000)
        }
    };
}

/**
 * 场景工厂：每个场景独立 JSDOM + 独立 Vue/MeetCore 实例
 * opts: { echarts: bool, trend: array, size: {w,h} | 'zero-then-ready' }
 */
function makeDom(opts) {
    const dom = new JSDOM(
        '<!DOCTYPE html><html><head><meta name="csrf-token" content="T"></head><body>' + html +
        '<script type="application/json" id="pageConfig">' +
        JSON.stringify({ statsUrl: '/console/m/swa_meeting/dashboard', entries: ENTRIES }) +
        '</script></body></html>',
        { pretendToBeVisual: true, runScripts: 'outside-only', url: 'http://localhost/' }
    );
    const w = dom.window;
    w.eval(readFramework('public/static/vue/vue.global.js'));

    const calls = { init: 0, setOption: 0, lastOption: null };
    if (opts.echarts !== false) {
        w.echarts = {
            init: function () { calls.init++; return { setOption: function (o) { calls.setOption++; calls.lastOption = o; }, resize: function () {}, dispose: function () {} }; }
        };
    }

    w.fetch = function () {
        return Promise.resolve({ status: 200, text: () => Promise.resolve(JSON.stringify(statsPayload(opts.trend))) });
    };

    // 剪贴板桩
    let copied = '';
    Object.defineProperty(w.navigator, 'clipboard', {
        value: { writeText: (t) => { copied = t; return Promise.resolve(); } }, configurable: true
    });

    w.eval(read('public/assets/js/console/vue3/console-core-1.0.2.js'));

    const tick = (ms) => new Promise((r) => setTimeout(r, ms));
    const qa = (sel) => Array.from(w.document.querySelectorAll(sel));
    const byText = (tag, text) => qa(tag).filter((el) => (el.textContent || '').indexOf(text) >= 0)[0];
    const click = (el) => el.dispatchEvent(new w.MouseEvent('click', { bubbles: true }));

    // 图表容器：jsdom 不做布局（clientWidth 恒 0），用 getter 模拟尺寸。
    // 注意 Vue 渲染后 ref 属性会被剥离，用内联高度样式定位。
    let clientW = 0, clientH = 0;
    if (typeof opts.size === 'object') { clientW = opts.size.w; clientH = opts.size.h; }
    function stubChartSize() {
        // Vue 会把 style 归一化为 "height: 256px;"（冒号后带空格）
        const el = qa('div').filter((d) => /height:\s*256px/.test(d.getAttribute('style') || ''))[0];
        if (el) {
            Object.defineProperty(el, 'clientWidth', { get: () => clientW, configurable: true });
            Object.defineProperty(el, 'clientHeight', { get: () => clientH, configurable: true });
        }
        return { el, setW: (v) => { clientW = v; }, setH: (v) => { clientH = v; } };
    }

    // 挂载页面 JS（console-core 已在 w 上，MeetCore.cfg 读 pageConfig）
    w.eval(read('public/assets/js/console/vue3/dashboard-1.0.2.js'));

    return { dom, w, calls, tick, qa, byText, click, stubChartSize, copied: () => copied, toast: w.MeetCore.toast };
}

(async function run() {
    console.log('\n概览页行为测试（真实模板 + 真实 Vue3 + echarts 桩 / jquery.qrcode 真库）');
    console.log('─'.repeat(66));

    /* ── [A] 正常场景 ── */
    {
        const S = makeDom({ trend: NORMAL_TREND, size: { w: 680, h: 256 } });
        await S.tick(150);
        S.stubChartSize();
        await S.tick(350);
        check('[A1] 容器尺寸就绪时 echarts.init 被调用', S.calls.init === 1, 'init=' + S.calls.init);
        check('[A2] setOption 被调用且仅一次', S.calls.setOption === 1, 'setOption=' + S.calls.setOption);
        check('[A3] x 轴 7 天日期', S.calls.lastOption && S.calls.lastOption.xAxis.data.length === 7);
        check('[A4] 两个系列（视频/语音）', S.calls.lastOption && S.calls.lastOption.series.length === 2);
        check('[A5] 视频系列数据与接口一致',
            S.calls.lastOption && JSON.stringify(S.calls.lastOption.series[0].data) === JSON.stringify([2, 5, 8, 3, 6, 9, 4]));

        /* [E] 客户端常用入口 */
        const entryUrls = S.qa('.font-mono');
        check('[E1] 入口卡片 3 张', entryUrls.length === 3, 'count=' + entryUrls.length);
        check('[E2] 卡片显示完整链接', entryUrls.some((c) => (c.textContent || '').indexOf('app/m/swa_meeting/room?i=1') >= 0));
        check('[E3] 标题渲染（客户端首页/会议号入会/个人中心）',
            !!S.byText('div', '客户端首页') && !!S.byText('div', '会议号入会') && !!S.byText('div', '个人中心'));
        check('[E4] 图标 svg 渲染（v-html）', S.qa('svg').length >= 3);

        const copyBtn = S.byText('button', '复制链接');
        check('[E5] 找到复制按钮', !!copyBtn);
        if (copyBtn) {
            S.click(copyBtn);
            await S.tick(80);
            check('[E6] 复制写入剪贴板', S.copied().indexOf('app/m/swa_meeting') >= 0, 'copied=' + S.copied());
        }

        // 二维码：加载框架真库 jquery + jquery.qrcode
        S.w.eval(readFramework('public/static/js/jquery-1.11.1.min.js'));
        S.w.eval(readFramework('public/static/js/jquery.qrcode.min.js'));
        check('[E7] jquery + qrcode 库加载', !!S.w.jQuery && !!S.w.jQuery.fn.qrcode);

        const qrBtn = S.byText('button', '二维码');
        check('[E8] 找到二维码按钮', !!qrBtn);
        if (qrBtn) {
            S.click(qrBtn);
            await S.tick(150);
            const box = S.w.document.getElementById('qr-box');
            check('[E9] 二维码弹窗打开', !!S.w.document.querySelector('.fixed.inset-0'));
            check('[E10] 弹窗标题正确', !!S.byText('div', '客户端首页'));
            const qrTables = box ? box.querySelectorAll('table') : [];
            check('[E11] 二维码渲染成功（jsdom 无 canvas 2d → 降级 table 渲染）', qrTables.length === 1, 'tables=' + qrTables.length);
            if (qrTables.length) {
                const dark = Array.from(qrTables[0].querySelectorAll('td'))
                    .filter((td) => /rgb\(0,\s*0,\s*0\)/.test(td.getAttribute('style') || '')).length;
                check('[E12] 二维码矩阵有效（黑色模块 > 50）', dark > 50, 'dark=' + dark);
            }
            check('[E13] 弹窗内显示链接', !!S.byText('div', 'app/m/swa_meeting/room?i=1'));
            check('[E14] 弹窗内扫码提示', !!S.byText('div', '扫一扫'));

            const closeBtn = S.byText('button', '关闭');
            if (closeBtn) { S.click(closeBtn); await S.tick(60); }
            check('[E15] 关闭弹窗后遮罩移除', !S.w.document.querySelector('.fixed.inset-0'));

            // 再次打开：Vue 重建 #qr-box 后仍能渲染（幂等）
            const qrBtn2 = S.byText('button', '二维码');
            if (qrBtn2) {
                S.click(qrBtn2);
                await S.tick(150);
                const box2 = S.w.document.getElementById('qr-box');
                check('[E16] 二次打开仍正常渲染', box2 && box2.querySelectorAll('table').length === 1);
            }
        }
    }

    /* ── [B] 0 尺寸等待（线上空白根因的修复验证） ── */
    {
        const S = makeDom({ trend: NORMAL_TREND, size: 'zero-then-ready' });
        await S.tick(150);
        const stub = S.stubChartSize(); // 仍为 0
        await S.tick(250);
        check('[B1] 容器 0 尺寸时不立即 init（等待 Tailwind 样式注入）', S.calls.init === 0, 'init=' + S.calls.init);
        stub.setW(680); stub.setH(256); // 模拟样式注入完成
        await S.tick(400);
        check('[B2] 尺寸就绪后完成 init', S.calls.init === 1, 'init=' + S.calls.init);
        check('[B3] setOption 数据就位', S.calls.setOption === 1);
    }

    /* ── [C] 数据全 0 → 空态文案 ── */
    {
        const S = makeDom({
            trend: [{ date: '11-08', video: 0, audio: 0 }, { date: '11-09', video: 0, audio: 0 }],
            size: { w: 680, h: 256 }
        });
        await S.tick(150);
        S.stubChartSize();
        await S.tick(350);
        check('[C1] 显示空态文案「近 7 天暂无新建会议」', !!S.byText('div', '近 7 天暂无新建会议'));
        check('[C2] 不初始化图表', S.calls.init === 0, 'init=' + S.calls.init);
    }

    /* ── [D] echarts 未加载 → 红字提示 ── */
    {
        const S = makeDom({ echarts: false, trend: NORMAL_TREND, size: { w: 680, h: 256 } });
        await S.tick(150);
        S.stubChartSize();
        await S.tick(350);
        check('[D1] 显示「图表组件加载失败」提示', !!S.byText('div', '图表组件（echarts）加载失败'));
        check('[D2] 不初始化图表', S.calls.init === 0, 'init=' + S.calls.init);
        // 入口卡片不依赖 echarts，照常可用
        check('[D3] 入口卡片照常渲染', S.qa('.font-mono').length === 3);
    }

    console.log('─'.repeat(66));
    console.log('结果: ' + pass + ' 通过 / ' + fail + ' 失败');
    process.exit(fail ? 1 : 0);
})().catch((e) => { console.error('测试执行异常：', e); process.exit(1); });
