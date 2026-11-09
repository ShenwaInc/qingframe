/**
 * console-boost-pages-test.js — 加量包三页行为测试（SM-014）
 *
 * 覆盖：
 *  A. 加量包列表：首屏加载、累计到账展示、上下架 toggle、删除
 *  B. 购买记录：统计卡、状态文案、发放弹窗全流程（选用户→选加量包→选套餐→发放）、
 *     作废（含二次确认）、删除
 *  C. 使用记录：首屏加载、到账分钟与余额变化展示、uid 深链过滤
 *
 * 依赖：jsdom（未装时 mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom）
 * 运行：node tasks/swa_meeting/tools/console-boost-pages-test.js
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

let pass = 0, fail = 0;
const ok = (n) => { pass++; console.log('  \u2713 ' + n); };
const no = (n, extra) => { fail++; console.log('  \u2717 ' + n + (extra ? '\n      ' + extra : '')); };
const check = (n, cond, extra) => cond ? ok(n) : no(n, extra);

function renderBlade(blade) {
    const m = blade.match(/@section\('content'\)([\s\S]*?)@endsection/);
    if (!m) throw new Error("未找到 @section('content')");
    return m[1]
        .replace(/\{\{--[\s\S]*?--\}\}/g, '')
        .replace(/\{\{[\s\S]*?\}\}/g, '')
        .replace(/\{!![\s\S]*?!!\}/g, '')
        .replace(/@(php|endphp)\b[^\n]*/g, '');
}

/**
 * 造一个页面环境：真实模板 + 真实 Vue3 + 真实 MeetCore + 按页面定制的 fetch 桩
 */
function makePage(viewFile, jsFile, pageConfig, handleFetch, url) {
    const html = renderBlade(read(viewFile));
    const dom = new JSDOM(
        '<!DOCTYPE html><html><head><meta name="csrf-token" content="T"></head><body>' + html +
        '<script type="application/json" id="pageConfig">' + JSON.stringify(pageConfig) + '</script></body></html>',
        { pretendToBeVisual: true, runScripts: 'outside-only', url: url || 'http://localhost/' }
    );
    dom.window.eval(fs.readFileSync(path.join(ROOT, 'public/static/vue/vue.global.js'), 'utf8'));
    dom.window.eval(read('public/assets/js/console/vue3/console-core-1.0.2.js'));

    const requests = [];
    dom.window.fetch = function (u, init) {
        init = init || {};
        const method = (init.method || 'GET').toUpperCase();
        const isGet = method === 'GET';
        const params = new URLSearchParams(isGet ? String(u).split('?')[1] || '' : (init.body || '').toString());
        const opt = params.get('opt') || 'index';
        requests.push({ method, opt, params });
        const payload = handleFetch(opt, params) || { code: 0, data: null };
        return Promise.resolve({ status: 200, text: () => Promise.resolve(JSON.stringify(payload)) });
    };
    dom.window.MeetCore.confirmDialog = function (msg) { confirmTexts.push(msg); return Promise.resolve(true); };

    dom.window.eval(read(jsFile));
    return { dom, requests };
}

const confirmTexts = [];
const tick = (ms = 60) => new Promise((r) => setTimeout(r, ms));

(async function run() {
    console.log('\n加量包三页行为测试（真实模板 + 真实 Vue3）');
    console.log('─'.repeat(66));

    /* ═════ A. 加量包列表 ═════ */
    {
        const BOOSTS = [
            { id: 1, title: '60 分钟加量包', minutes: 60, original_price: 30, price: 20, member_price: 15, status: '1', displayorder: 0, remark: '', usage_times: 2, usage_minutes: 120 },
            { id: 2, title: '200 分钟加量包', minutes: 200, original_price: 80, price: 60, member_price: 0, status: '0', displayorder: 1, remark: '大额优惠', usage_times: 0, usage_minutes: 0 }
        ];
        const page = makePage(
            'views/site/console/boost.blade.php',
            'public/assets/js/console/vue3/boost-1.0.2.js',
            { apiUrl: '/console/m/swa_meeting/boost' },
            (opt) => opt === 'json' ? { code: 0, data: { list: BOOSTS, total: 2, page: 1, size: 20 } } : { code: 0, data: { id: 99, editUrl: '/console/m/swa_meeting/boost?opt=edit&id=99' } }
        );
        const { dom, requests } = page;
        await tick(150);
        console.log('\n【A】加量包列表');

        check('[A1] 首屏请求 opt=json', requests.some((r) => r.opt === 'json'));
        const body = dom.window.document.querySelector('tbody').textContent.replace(/\s+/g, ' ');
        check('[A2] 渲染 2 个加量包', dom.window.document.querySelectorAll('tbody tr').length === 2);
        check('[A3] 显示名称与加量时长', /60 分钟加量包/.test(body) && /1 小时/.test(body), body.slice(0, 120));
        check('[A4] 显示累计到账（次数与分钟）', /2 次/.test(body) && /2 小时/.test(body), body.slice(0, 200));
        check('[A5] 会员价展示', /会员 ¥15/.test(body));

        const toggles = dom.window.document.querySelectorAll('tbody button[role=switch]');
        check('[A6] 每行有上下架开关', toggles.length === 2);
        // SM-020：tinyint 返回字符串 "1"，开关必须仍显示开启态（此前恒为下架）
        const sw1 = toggles[0];
        check('[A6.1] 字符串 status="1" 渲染为开启态（绿色 + aria-checked）',
            !!sw1 && /bg-emerald-500/.test(sw1.className) && sw1.getAttribute('aria-checked') === 'true',
            sw1 ? 'class=' + sw1.className + ' aria=' + sw1.getAttribute('aria-checked') : '未找到');
        const sw2 = toggles[1];
        check('[A6.2] 字符串 status="0" 渲染为下架态',
            !!sw2 && /bg-gray-300/.test(sw2.className) && sw2.getAttribute('aria-checked') === 'false',
            sw2 ? 'class=' + sw2.className : '未找到');
        toggles[1].dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));
        await tick(120);
        const tog = requests.filter((r) => r.opt === 'toggle')[0];
        check('[A7] 点开关提交 opt=toggle', !!tog && tog.params.get('id') === '2', tog ? String(tog.params) : '');

        const delBtn = dom.window.document.querySelectorAll('tbody button').length;
        check('[A8] 有删除按钮入口', delBtn >= 4, 'buttons=' + delBtn);

        // SM-019：复制定义
        const copyBtn = Array.from(dom.window.document.querySelectorAll('tbody button')).find((b) => (b.textContent || '').trim() === '复制');
        check('[A9] 操作列有「复制」', !!copyBtn);
        if (copyBtn) {
            copyBtn.click();
            await tick(60);
            const okBtn = Array.from(dom.window.document.querySelectorAll('button')).find((b) => /复制/.test(b.textContent || '') && b.closest('.fixed'));
            if (okBtn) okBtn.click();
            await tick(80);
        }
        const copyReq = requests.find((r) => r.opt === 'copy');
        check('[A10] 点复制提交 opt=copy（带 id）', !!copyReq && copyReq.params.get('id') === '1', copyReq ? String(copyReq.params) : '未请求');
    }

    /* ═════ B. 购买记录（含发放全流程）═════ */
    {
        const BUYS = [
            { id: 21, uid: 3, boost_id: 1, boost_title: '60 分钟加量包', minutes: 60, price: 0, source: 'gift', order_id: 0, status: 1, remark: '', createtime_text: '2026-11-07 10:00', user_name: '张三', user_mobile: '13800000000', status_text: '已完成', source_text: '后台发放' },
            { id: 22, uid: 4, boost_id: 2, boost_title: '200 分钟加量包', minutes: 200, price: 60, source: 'buy', order_id: 9, status: 0, remark: '', createtime_text: '2026-11-07 11:00', user_name: '李四', user_mobile: '', status_text: '待支付', source_text: '购买' },
            { id: 23, uid: 5, boost_id: 1, boost_title: '60 分钟加量包', minutes: 60, price: 0, source: 'gift', order_id: 0, status: 2, remark: '误发', createtime_text: '2026-11-06 09:00', user_name: '王五', user_mobile: '', status_text: '已作废', source_text: '后台发放' }
        ];
        const STATS = { total: 3, done: 1, pending: 1, revoked: 1, minutes: 60, paid: 0 };
        const page = makePage(
            'views/site/console/boost_buy.blade.php',
            'public/assets/js/console/vue3/boost-buy-1.0.1.js',
            { apiUrl: '/console/m/swa_meeting/boost_buy', useUrl: '/console/m/swa_meeting/boost_use', boostOptions: [{ id: 1, title: '60 分钟加量包' }, { id: 2, title: '200 分钟加量包' }] },
            (opt) => {
                if (opt === 'json') return { code: 0, data: { list: BUYS, total: 3, page: 1, size: 20, scope: 'all', stats: STATS } };
                if (opt === 'boost_options') return { code: 0, data: [{ id: 1, title: '60 分钟加量包', minutes: 60, price: 20 }] };
                if (opt === 'user_search') return { code: 0, data: [{ id: 3, nickname: '张三', realname: '', username: 'zhang' }] };
                if (opt === 'user_packages') return { code: 0, data: [{ id: 11, package_id: 1, package_title: '200 分钟标准包', minutes_left: 120, expiretime: 0, expiretime_text: '永久' }] };
                if (opt === 'update') return { code: 0, data: null };
                return { code: 0, data: null };
            }
        );
        const { dom, requests } = page;
        await tick(150);
        console.log('\n【B】购买记录');

        check('[B1] 首屏请求 opt=json', requests.some((r) => r.opt === 'json'));
        const cards = dom.window.document.querySelectorAll('div.grid > button');
        check('[B2] 渲染 4 张统计卡', cards.length === 4, 'count=' + cards.length);
        const cardText = Array.from(cards).map((c) => (c.textContent || '').replace(/\s+/g, ' ').trim()).join(' | ');
        check('[B3] 已完成卡带累计到账分钟', /已完成/.test(cardText) && /累计到账 1 小时/.test(cardText), cardText);
        const tbody = dom.window.document.querySelector('tbody').textContent.replace(/\s+/g, ' ');
        check('[B4] 状态三态文案', /已完成/.test(tbody) && /待支付/.test(tbody) && /已作废/.test(tbody));
        check('[B5] 免费发放与实付区分', /免费发放/.test(tbody) && /¥60/.test(tbody), tbody.slice(0, 200));

        const useLink = dom.window.document.querySelector('tbody a');
        check('[B6] 「到账」深链指向使用记录并带 uid', !!useLink && /boost_use\?uid=3$/.test(useLink.getAttribute('href')), useLink && useLink.getAttribute('href'));

        /* 发放全流程 */
        const grantBtn = Array.from(dom.window.document.querySelectorAll('button')).filter((b) => (b.textContent || '').trim() === '发放加量包')[0];
        check('[B7] 找到【发放加量包】按钮', !!grantBtn);
        grantBtn.dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));
        await tick(120);
        check('[B8] 打开弹窗即拉取在架加量包（opt=boost_options）', requests.some((r) => r.opt === 'boost_options'));

        // 弹窗内的用户搜索输入框（工具栏记录搜索框 placeholder 也含"昵称"，必须用弹窗容器限定）
        const kwInput = dom.window.document.querySelector('.fixed input[type=text]');
        kwInput.value = '张';
        kwInput.dispatchEvent(new dom.window.Event('input', { bubbles: true }));
        await tick(30);
        // 弹窗内的「搜索」按钮（工具栏也有一个同名按钮，取最后一个 = 弹窗里的）
        const searchBtn = Array.from(dom.window.document.querySelectorAll('button')).filter((b) => (b.textContent || '').trim() === '搜索').pop();
        searchBtn.dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));
        await tick(120);
        check('[B9] 用户搜索请求 opt=user_search 且带关键词', requests.some((r) => r.opt === 'user_search' && r.params.get('keyword') === '张'));

        const userRow = Array.from(dom.window.document.querySelectorAll('button')).filter((b) => (b.textContent || '').indexOf('张三') >= 0)[0];
        check('[B10] 搜索结果渲染用户', !!userRow);
        userRow.dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));
        await tick(120);
        check('[B11] 选定用户后拉取生效套餐（opt=user_packages）', requests.some((r) => r.opt === 'user_packages' && r.params.get('uid') === '3'));

        const selects = dom.window.document.querySelectorAll('.fixed select');
        const boostSel = selects[0];
        const pkgSel = selects[1];
        check('[B12] 加量包与套餐下拉渲染', selects.length >= 2 && /60 分钟加量包/.test(boostSel.textContent) && /200 分钟标准包/.test(pkgSel.textContent));
        boostSel.value = '1';
        boostSel.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
        pkgSel.value = '11';
        pkgSel.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
        await tick(30);

        const submitBtn = Array.from(dom.window.document.querySelectorAll('button')).filter((b) => (b.textContent || '').trim() === '发放')[0];
        check('[B13] 找到【发放】提交按钮', !!submitBtn);
        submitBtn.dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));
        await tick(150);
        const grant = requests.filter((r) => r.opt === 'grant')[0];
        check('[B14] 提交 opt=grant', !!grant, requests.map((r) => r.opt).join(','));
        check('[B15] 带 uid / boost_id / package_id', !!grant && grant.params.get('uid') === '3' && grant.params.get('boost_id') === '1' && grant.params.get('package_id') === '11', grant ? String(grant.params) : '');
        check('[B16] 发放后弹窗关闭', !Array.from(dom.window.document.querySelectorAll('h3')).some((h) => /发放加量包/.test(h.textContent || '')));

        /* 作废与删除 */
        const revokeBtn = Array.from(dom.window.document.querySelectorAll('tbody button')).filter((b) => (b.textContent || '').trim() === '作废')[0];
        check('[B17] 找到【作废】按钮', !!revokeBtn);
        revokeBtn.dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));
        await tick(150);
        check('[B18] 作废前提示不回收已到账额度', confirmTexts.some((t) => /不会被回收/.test(t)), confirmTexts.join(' / '));
        const rev = requests.filter((r) => r.opt === 'revoke')[0];
        check('[B19] 提交 opt=revoke value=2', !!rev && rev.params.get('value') === '2', rev ? String(rev.params) : '');

        const delBtn = Array.from(dom.window.document.querySelectorAll('tbody button')).filter((b) => (b.textContent || '').trim() === '删除')[0];
        delBtn.dispatchEvent(new dom.window.MouseEvent('click', { bubbles: true }));
        await tick(150);
        check('[B20] 提交 opt=delete', requests.some((r) => r.opt === 'delete'));

        // SM-019：按加量包筛选
        const bBoostSel = Array.from(dom.window.document.querySelectorAll('select')).find((sel) => Array.from(sel.options).some((o) => o.value === '1' && /60 分钟加量包/.test(o.textContent || '')));
        check('[B21] 工具栏有「全部加量包」筛选下拉', !!bBoostSel && /全部加量包/.test(bBoostSel.options[0].textContent || ''));
        if (bBoostSel) {
            bBoostSel.value = '1';
            bBoostSel.dispatchEvent(new dom.window.Event('change'));
            await tick(80);
        }
        const filterReq = requests.filter((r) => r.opt === 'json').pop();
        check('[B22] 选加量包后请求带 boost_id=1', !!filterReq && filterReq.params.get('boost_id') === '1', filterReq ? String(filterReq.params) : '');

        // SM-019：调整备注
        const remarkBtn = Array.from(dom.window.document.querySelectorAll('tbody button')).find((b) => (b.textContent || '').trim() === '备注');
        check('[B23] 操作列有「备注」', !!remarkBtn);
        if (remarkBtn) {
            remarkBtn.click();
            await tick(60);
            const saveBtn = Array.from(dom.window.document.querySelectorAll('.fixed button')).find((b) => /保存/.test(b.textContent || ''));
            check('[B24] 弹窗打开且含保存按钮', !!saveBtn);
            if (saveBtn) {
                saveBtn.click();
                await tick(80);
            }
        }
        check('[B25] 提交 opt=update', requests.some((r) => r.opt === 'update'));
    }

    /* ═════ C. 使用记录（含 uid 深链）═════ */
    {
        const USES = [
            { id: 31, uid: 3, buy_id: 21, boost_id: 1, boost_title: '60 分钟加量包', package_id: 11, package_title: '200 分钟标准包', minutes: 60, minutes_before: 120, minutes_after: 180, remark: '客服补偿', createtime_text: '2026-11-07 10:00', user_name: '张三', user_mobile: '13800000000' }
        ];
        const page = makePage(
            'views/site/console/boost_use.blade.php',
            'public/assets/js/console/vue3/boost-use-1.0.1.js',
            { apiUrl: '/console/m/swa_meeting/boost_use', boostOptions: [{ id: 1, title: '60 分钟加量包' }, { id: 2, title: '200 分钟加量包' }] },
            (opt) => opt === 'json' ? { code: 0, data: { list: USES, total: 1, page: 1, size: 20, stats: { total: 1, minutes: 60, users: 1 } } } : { code: 0, data: null },
            'http://localhost/console/m/swa_meeting/boost_use?uid=3'
        );
        const { dom, requests } = page;
        await tick(150);
        console.log('\n【C】使用记录');

        const first = requests.filter((r) => r.opt === 'json')[0];
        check('[C1] 首屏请求 opt=json', !!first);
        check('[C2] uid 深链自动过滤（params 带 uid=3）', !!first && first.params.get('uid') === '3', first ? String(first.params) : '');

        const chip = dom.window.document.body.textContent.replace(/\s+/g, ' ');
        check('[C3] 显示「仅看用户 3」过滤标签', /仅看用户 3/.test(chip));

        const tbody = dom.window.document.querySelector('tbody').textContent.replace(/\s+/g, ' ');
        check('[C4] 到账分钟显示 +60', /\+60 分钟/.test(tbody), tbody.slice(0, 150));
        check('[C5] 余额变化 120 → 180', /120\s*→\s*180/.test(tbody), tbody.slice(0, 200));
        check('[C6] 关联购买记录 ID', /购买记录 #21/.test(tbody));

        const stats = dom.window.document.querySelectorAll('div.grid > div');
        check('[C7] 渲染 3 张统计卡', stats.length === 3, 'count=' + stats.length);
        const statText = Array.from(stats).map((s) => (s.textContent || '').replace(/\s+/g, ' ')).join(' | ');
        check('[C8] 统计：1 笔 / 60 分钟 / 1 用户', /到账笔数/.test(statText) && /涉及用户/.test(statText) && /1 小时/.test(statText), statText);

        // 没有任何写操作入口（只读账本）
        const actionBtns = Array.from(dom.window.document.querySelectorAll('tbody button'));
        check('[C9] 只读账本：表格内无操作按钮', actionBtns.length === 0, 'buttons=' + actionBtns.length);
        check('[C10] 未发起任何写请求', !requests.some((r) => r.method === 'POST'), requests.map((r) => r.opt).join(','));

        // SM-019：按加量包筛选（只读账本也支持）
        const cBoostSel = Array.from(dom.window.document.querySelectorAll('select')).find((sel) => /全部加量包/.test((sel.options[0] || {}).textContent || ''));
        check('[C11] 工具栏有加量包筛选下拉', !!cBoostSel);
        if (cBoostSel) {
            cBoostSel.value = '2';
            cBoostSel.dispatchEvent(new dom.window.Event('change'));
            await tick(80);
        }
        const cReq = requests.filter((r) => r.opt === 'json').pop();
        check('[C12] 选加量包后请求带 boost_id=2（仍无写操作）', !!cReq && cReq.params.get('boost_id') === '2' && !requests.some((r) => r.method === 'POST'), cReq ? String(cReq.params) : '未请求');
    }

    console.log('\n' + '─'.repeat(66));
    console.log('结果: ' + pass + ' 通过 / ' + fail + ' 失败');
    process.exit(fail ? 1 : 0);
})();
