/**
 * console-user-pages-test.js — 会员管理（列表页 + 新增/编辑页）行为测试
 *
 * 背景（SM-016）：后台会员管理存在几处「界面能点、实际没生效」的问题：
 *   1. 编辑页手机号输入框可编辑，但前端不提交、后端白名单也没有 mobile
 *      → 改手机号提示"已保存"，数据没变；手机号是登录凭据，还必须同步账号中心
 *   2. 批量删除只删 swa_meet_user，持包/加量包/额度流水全变孤儿
 *   3. 编辑页 page_json 直接下发整个模型，把 token（加入会议凭据）带到了页面上
 *   4. 昵称/姓名超长没有校验，直接撞列宽报 SQL 错
 *
 * 覆盖：
 *  [A] 列表页：渲染、关键词/状态/等级筛选、行内改等级与状态、全选、批量禁用、
 *      批量删除（确认框 → ids[]）、翻页、编辑链接
 *  [B] 编辑页：字段预填（含 datetime-local 格式）、保存 payload 含 mobile 与
 *      时间戳 viptime、手机号格式前端拦截、持包列表/发放/移除
 *  [C] 新增页：不渲染套餐区、缺手机与邮箱被拦截、payload 含 mobile/password
 *
 * 依赖：jsdom（未装时 mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom）
 * 运行：node tasks/swa_meeting/tools/console-user-pages-test.js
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

/* ── 从真实 Blade 抽 content 区块（去 Blade 语法，保留 Vue 指令）── */
function renderBlade(file) {
    const m = read(file).match(/@section\('content'\)([\s\S]*?)@endsection/);
    if (!m) throw new Error('未找到 @section(\'content\')：' + file);
    return m[1]
        .replace(/\{\{--[\s\S]*?--\}\}/g, '')
        .replace(/\{\{[\s\S]*?\}\}/g, '')
        .replace(/\{!![\s\S]*?!!\}/g, '');
}

const LIST_HTML = renderBlade('views/site/console/user.blade.php');
const EDIT_HTML = renderBlade('views/site/console/user_edit.blade.php');

const LIST_CFG = { apiUrl: '/console/m/swa_meeting/user' };

const USERS = [
    {
        id: 11, nickname: '王小明', realname: '王小明', username: '13800000001',
        mobile: '13800000001', avatar: '2026/11/a.jpg',
        avatar_url: 'http://localhost/storage/2026/11/a.jpg',
        level: 1, viptime: 1795000000,
        credit: '120.00', gift_credit: '0.00', createtime: 1762000000, status: '1'
    },
    {
        id: 12, nickname: '李四', realname: '', username: 'lisi@example.com',
        mobile: '', avatar: '', level: 0, viptime: 0,
        credit: '0.00', gift_credit: '0.00', createtime: 1762100000, status: '0'
    }
];

const DETAIL = {
    id: 11, nickname: '王小明', realname: '王小明', username: '13800000001',
    mobile: '13800000001', avatar: '2026/11/a.jpg',
    avatar_url: 'http://localhost/storage/2026/11/a.jpg',
    level: 1, viptime: 1795000000,
    credit: '120.00', gift_credit: '0.00', status: '0',
    createtime: 1762000000, updatetime: 1762000000
};

const HOLDINGS = [{
    id: 91, package_id: 3, package_title: '标准版 1000 分钟',
    minutes_total: 1000, minutes_left: 820, expiretime: 1800000000,
    source: 'gift', status: 1
}];

const PKG_OPTIONS = [
    { id: 3, title: '标准版', minutes: 1000, validity_days: 365, max_members: 25, price: '299.00' },
    { id: 4, title: '旗舰版', minutes: 5000, validity_days: 0, max_members: 100, price: '999.00' }
];

/**
 * 场景工厂：独立 JSDOM + 独立 Vue/MeetCore + 独立请求记录
 * @param {object} opts { html, cfg, fetchData }
 */
function makeDom(opts) {
    const dom = new JSDOM(
        '<!DOCTYPE html><html><head><meta name="csrf-token" content="T"></head><body>' + opts.html +
        '<script type="application/json" id="pageConfig">' + JSON.stringify(opts.cfg) + '</script>' +
        '</body></html>',
        { pretendToBeVisual: true, runScripts: 'outside-only', url: 'http://localhost/' }
    );
    const w = dom.window;
    w.eval(readFramework('public/static/vue/vue.global.js'));

    const requests = [];
    w.fetch = function (url, init) {
        init = init || {};
        const method = (init.method || 'GET').toUpperCase();
        const raw = method === 'GET' ? (String(url).split('?')[1] || '') : (init.body ? init.body.toString() : '');
        const params = new URLSearchParams(raw);
        const opt = params.get('opt') || (opts.defaultOpt || 'json');
        requests.push({ method, url: String(url), opt, params });

        const data = opts.fetchData(opt, params);
        return Promise.resolve({
            status: 200,
            text: () => Promise.resolve(JSON.stringify({ code: 0, data }))
        });
    };

    w.eval(read('public/assets/js/console/vue3/console-core-1.0.2.js'));

    const tick = (ms = 60) => new Promise((r) => setTimeout(r, ms));
    const q = (sel) => w.document.querySelector(sel);
    const qa = (sel) => Array.from(w.document.querySelectorAll(sel));
    const byText = (tag, text) => qa(tag).filter((el) => (el.textContent || '').trim().indexOf(text) >= 0)[0];
    const click = (el) => el.dispatchEvent(new w.MouseEvent('click', { bubbles: true }));
    const setInput = (el, val) => {
        el.value = val;
        el.dispatchEvent(new w.Event('input', { bubbles: true }));
    };
    const setSelect = (el, val) => {
        el.value = val;
        el.dispatchEvent(new w.Event('change', { bubbles: true }));
    };
    // 确认框：点里面的「确定/删除」按钮
    const confirmYes = async () => {
        await tick(40);
        const btn = qa('[data-act="ok"]').pop();
        if (btn) click(btn);
        await tick(80);
    };

    return { dom, w, requests, tick, q, qa, byText, click, setInput, setSelect, confirmYes };
}

(async function run() {
    console.log('\n会员管理页面行为测试（真实模板 + 真实 Vue3）');
    console.log('─'.repeat(70));

    /* ══════════════ A. 列表页 ══════════════ */
    console.log('\n[A] 用户列表页');
    const A = makeDom({
        html: LIST_HTML,
        cfg: LIST_CFG,
        fetchData: (opt) => {
            if (opt === 'json') return { list: USERS, total: 2, page: 1, size: 20 };
            return {};
        }
    });
    A.w.eval(read('public/assets/js/console/vue3/user-1.0.2.js'));
    await A.tick(140);

    check('[A1] 挂载后请求 opt=json', A.requests.some((r) => r.opt === 'json'));
    const rows = A.qa('tbody tr').filter((tr) => tr.querySelector('input[type=checkbox]'));
    check('[A2] 渲染 2 行用户', rows.length === 2, 'rows=' + rows.length);
    check('[A3] 行内展示昵称与 ID',
        A.w.document.body.textContent.indexOf('王小明') >= 0 &&
        A.w.document.body.textContent.indexOf('ID 11') >= 0);
    check('[A4] 手机号列展示（第 2 行无手机号显示用户名）',
        A.w.document.body.textContent.indexOf('13800000001') >= 0 &&
        A.w.document.body.textContent.indexOf('lisi@example.com') >= 0);

    // 关键词搜索
    const kw = A.q('input[placeholder*="昵称"]');
    check('[A5] 找到关键词输入框', !!kw);
    A.setInput(kw, '王小明');
    await A.tick(20);
    A.click(A.byText('button', '搜索'));
    await A.tick(120);
    const lastSearch = A.requests.filter((r) => r.opt === 'json').pop();
    check('[A6] 搜索请求带 keyword', !!lastSearch && lastSearch.params.get('keyword') === '王小明',
        lastSearch ? 'keyword=' + lastSearch.params.get('keyword') : '无请求');

    // 状态筛选：禁用(0)
    const selects = A.qa('select');
    const statusSel = selects[0];
    A.setSelect(statusSel, '0');
    await A.tick(20);
    A.click(A.byText('button', '搜索'));
    await A.tick(120);
    const lastStatus = A.requests.filter((r) => r.opt === 'json').pop();
    check('[A7] 状态筛选传 status=0', !!lastStatus && lastStatus.params.get('status') === '0',
        lastStatus ? 'status=' + lastStatus.params.get('status') : '无请求');

    // 等级筛选：管理员(2)
    const levelSel = A.qa('select')[1];
    A.setSelect(levelSel, '2');
    await A.tick(20);
    A.click(A.byText('button', '搜索'));
    await A.tick(120);
    const lastLevel = A.requests.filter((r) => r.opt === 'json').pop();
    check('[A8] 等级筛选传 level=2', !!lastLevel && lastLevel.params.get('level') === '2',
        lastLevel ? 'level=' + lastLevel.params.get('level') : '无请求');

    // 重置
    A.click(A.byText('button', '重置'));
    await A.tick(120);
    const lastReset = A.requests.filter((r) => r.opt === 'json').pop();
    check('[A9] 重置后不再带筛选参数',
        !!lastReset && !lastReset.params.get('keyword') && !lastReset.params.get('status') && !lastReset.params.get('level'));

    // 行内改等级 → change level
    const rowSelects = A.qa('tbody select');
    check('[A10] 每行有等级下拉', rowSelects.length === 2, 'count=' + rowSelects.length);
    A.setSelect(rowSelects[0], '2');
    await A.tick(120);
    const lvReq = A.requests.filter((r) => r.opt === 'change' && r.params.get('field') === 'level').pop();
    check('[A11] 改等级发 opt=change&field=level&value=2',
        !!lvReq && lvReq.params.get('value') === '2', lvReq ? lvReq.params.toString() : '无请求');
    check('[A12] 改等级的 id 以数组形式提交（id[]）',
        !!lvReq && lvReq.params.getAll('id[]').length === 1 && lvReq.params.getAll('id[]')[0] === '11',
        lvReq ? 'id[]=' + lvReq.params.getAll('id[]').join(',') : '无请求');

    // 状态开关 → change status
    const toggles = A.qa('button[role=switch]');
    check('[A13] 每行有状态开关', toggles.length === 2, 'count=' + toggles.length);
    A.click(toggles[1]);
    await A.tick(120);
    const stReq = A.requests.filter((r) => r.opt === 'change' && r.params.get('field') === 'status').pop();
    check('[A14] 点开关发 opt=change&field=status&value=1（第 2 行原本禁用）',
        !!stReq && stReq.params.get('value') === '1', stReq ? stReq.params.toString() : '无请求');

    // 全选 → 批量条出现
    const allBox = A.q('thead input[type=checkbox]');
    allBox.checked = true;
    allBox.dispatchEvent(new A.w.Event('change', { bubbles: true }));
    await A.tick(60);
    check('[A15] 全选后出现批量操作条', A.w.document.body.textContent.indexOf('已选 2 项') >= 0);

    // 批量禁用
    A.click(A.byText('button', '批量禁用'));
    await A.confirmYes();
    const batchReq = A.requests.filter((r) => r.opt === 'change' && r.params.get('field') === 'status' && r.params.get('value') === '0').pop();
    check('[A16] 批量禁用提交两个 id[]',
        !!batchReq && batchReq.params.getAll('id[]').length === 2,
        batchReq ? 'id[]=' + batchReq.params.getAll('id[]').join(',') : '无请求');

    // 批量删除 → 确认框 → batchDelete，ids[] 数组
    // 注意：批量禁用成功后 load() 会清空选中，必须重新全选
    const allBox2 = A.q('thead input[type=checkbox]');
    allBox2.checked = true;
    allBox2.dispatchEvent(new A.w.Event('change', { bubbles: true }));
    await A.tick(60);
    check('[A17.1] 重新全选后批量条恢复', A.w.document.body.textContent.indexOf('已选 2 项') >= 0);
    A.click(A.byText('button', '批量删除'));
    await A.confirmYes();
    const delReq = A.requests.filter((r) => r.opt === 'batchDelete').pop();
    check('[A17] 批量删除发 opt=batchDelete 且 ids 为数组',
        !!delReq && delReq.params.getAll('ids[]').length === 2,
        delReq ? 'ids[]=' + delReq.params.getAll('ids[]').join(',') : '无请求');

    // 编辑链接
    const editLink = A.qa('a').filter((a) => (a.textContent || '').trim() === '编辑')[0];
    check('[A18] 编辑链接指向 opt=edit&id=',
        !!editLink && /opt=edit/.test(editLink.getAttribute('href')) && /id=11/.test(editLink.getAttribute('href')),
        editLink ? editLink.getAttribute('href') : '未找到');

    // 翻页按钮可用性
    check('[A19] 首页「上一页」禁用', !!A.byText('button', '上一页') && A.byText('button', '上一页').disabled);

    // 状态开关必须能处理字符串 "1"（MySQL 驱动可能返回字符串 tinyint）
    const sw1 = A.qa('button[role=switch]')[0];
    check('[A20] status 为字符串 "1" 时开关渲染为开（aria-checked=true）',
        !!sw1 && sw1.getAttribute('aria-checked') === 'true',
        sw1 ? 'aria-checked=' + sw1.getAttribute('aria-checked') : '未找到');
    check('[A21] 开启态套用绿色背景类', !!sw1 && /bg-emerald-500/.test(sw1.className),
        sw1 ? sw1.className : '');

    // 头像渲染（SM-017）：库里存的是 attachment 相对路径，列表必须用后端 tomedia 后的 avatar_url
    const avatarImgs = A.qa('tbody img');
    check('[A22] 列表头像 src 用 avatar_url（不是库里的相对路径）',
        avatarImgs.length === 2 && avatarImgs[0].getAttribute('src') === 'http://localhost/storage/2026/11/a.jpg',
        avatarImgs.length ? 'src=' + avatarImgs[0].getAttribute('src') : '未找到头像');
    check('[A23] 无头像用户用内置占位图（不把空值/相对路径塞进 src）',
        avatarImgs.length === 2 && /^data:image\/svg\+xml/.test(avatarImgs[1].getAttribute('src') || ''),
        avatarImgs.length ? 'src=' + avatarImgs[1].getAttribute('src') : '未找到头像');

    /* ══════════════ B. 编辑页 ══════════════ */
    console.log('\n[B] 用户编辑页（含持包）');
    const B = makeDom({
        html: EDIT_HTML,
        cfg: { apiUrl: '/console/m/swa_meeting/user', detail: DETAIL },
        fetchData: (opt) => {
            if (opt === 'package_options') return PKG_OPTIONS;
            if (opt === 'packages') return HOLDINGS;
            if (opt === 'update') return 11;
            if (opt === 'package_grant') return 92;
            return {};
        }
    });
    B.w.eval(read('public/assets/js/console/vue3/user-edit-1.0.2.js'));
    await B.tick(160);

    const nickInput = B.q('input[maxlength="32"]');
    const mobileInput = B.q('input[type=tel]');
    const vipInput = B.q('input[type=datetime-local]');
    check('[B1] 昵称已预填', !!nickInput && nickInput.value === '王小明', nickInput ? nickInput.value : '未找到');
    check('[B2] 手机号已预填', !!mobileInput && mobileInput.value === '13800000001', mobileInput ? mobileInput.value : '未找到');
    check('[B3] VIP 到期渲染为 datetime-local 格式（YYYY-MM-DDTHH:mm）',
        !!vipInput && /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(vipInput.value),
        vipInput ? vipInput.value : '未找到');
    check('[B4] 编辑模式请求了持包列表 opt=packages & uid=11',
        B.requests.some((r) => r.opt === 'packages' && r.params.get('uid') === '11'));
    check('[B5] 持包列表渲染套餐名与剩余额度',
        B.w.document.body.textContent.indexOf('标准版 1000 分钟') >= 0 &&
        B.w.document.body.textContent.indexOf('剩 13 小时 40 分') >= 0,
        '未找到持包行');
    check('[B6] 发放下拉渲染在架套餐',
        B.qa('select option').some((o) => /标准版/.test(o.textContent) && /1000分钟/.test(o.textContent)));

    // ── 头像（SM-017）：选图走存储服务选择器，表单只提交相对路径 ──
    const avatarImgB = B.q('img[alt="头像"]');
    check('[B17] 头像预览用后端下发的 avatar_url',
        !!avatarImgB && avatarImgB.getAttribute('src') === 'http://localhost/storage/2026/11/a.jpg',
        avatarImgB ? 'src=' + avatarImgB.getAttribute('src') : '未找到头像');
    check('[B18] 头像区不再有手填 URL 输入框',
        !B.qa('input').some((i) => /https:\/\//.test(i.getAttribute('placeholder') || '')));

    let pickerOpts = null;
    B.w.MeetCore.imagePicker = function (o) {
        pickerOpts = o;
        return Promise.resolve({ path: '2026/11/b.jpg', url: 'http://localhost/storage/2026/11/b.jpg' });
    };
    B.click(B.byText('button', '选择图片'));
    await B.tick(80);
    check('[B19] 点「选择图片」调起选择器并带当前值与接口地址',
        !!pickerOpts && pickerOpts.value === '2026/11/a.jpg' && pickerOpts.apiUrl === '/console/m/swa_meeting/user',
        pickerOpts ? JSON.stringify({ value: pickerOpts.value, apiUrl: pickerOpts.apiUrl }) : '未调起');
    const avatarAfterPick = B.q('img[alt="头像"]');
    check('[B20] 选中后预览切换为新图地址',
        !!avatarAfterPick && avatarAfterPick.getAttribute('src') === 'http://localhost/storage/2026/11/b.jpg',
        avatarAfterPick ? 'src=' + avatarAfterPick.getAttribute('src') : '未找到头像');

    // 手机号格式错误 → 前端拦截
    const beforeSave = B.requests.filter((r) => r.opt === 'update').length;
    B.setInput(mobileInput, '12345');
    await B.tick(30);
    B.click(B.byText('button', '保存'));
    await B.tick(100);
    check('[B7] 手机号格式错误时拦截保存（不发 POST）',
        B.requests.filter((r) => r.opt === 'update').length === beforeSave);

    // 改手机号 + VIP → 保存：payload 必须带 row[mobile] 与时间戳 viptime
    B.setInput(mobileInput, '13900000002');
    await B.tick(30);
    const newVip = '2026-12-31T23:30';
    B.setInput(vipInput, newVip);
    await B.tick(30);
    B.click(B.byText('button', '保存'));
    await B.tick(140);
    const posts = B.requests.filter((r) => r.opt === 'update');
    const lastPost = posts[posts.length - 1];
    check('[B8] 编辑保存发出 POST opt=update',
        posts.length === beforeSave + 1, 'posts=' + posts.length);
    check('[B9] payload 含 row[mobile]=13900000002（修复点：原来根本不提交）',
        !!lastPost && lastPost.params.get('row[mobile]') === '13900000002',
        lastPost ? 'row[mobile]=' + lastPost.params.get('row[mobile]') : '无请求');
    check('[B10] payload 的 row[viptime] 是秒级时间戳（不是 datetime 字符串）',
        !!lastPost && /^\d+$/.test(lastPost.params.get('row[viptime]') || '') &&
        Number(lastPost.params.get('row[viptime]')) === Math.floor(Date.parse(newVip) / 1000),
        lastPost ? 'row[viptime]=' + lastPost.params.get('row[viptime]') : '无请求');
    check('[B11] 编辑保存带 id=11', !!lastPost && lastPost.params.get('id') === '11');
    check('[B21] 保存提交 row[avatar] 是新选的相对路径（不是完整 URL）',
        !!lastPost && lastPost.params.get('row[avatar]') === '2026/11/b.jpg',
        lastPost ? 'row[avatar]=' + lastPost.params.get('row[avatar]') : '无请求');

    // 详情 status 是字符串 "0"（禁用）→ 下拉必须选中「禁用」
    const statusSelEdit = B.qa('select').filter((s2) => {
        const texts = Array.from(s2.options).map((o) => (o.textContent || '').trim());
        return texts.indexOf('正常') >= 0 && texts.indexOf('禁用') >= 0;
    })[0];
    check('[B16] 详情 status 为字符串 "0" 时下拉正确选中禁用',
        !!statusSelEdit && statusSelEdit.value === '0',
        statusSelEdit ? 'value=' + statusSelEdit.value : '未找到');

    // 发放套餐
    const grantSel = B.qa('select').filter((s) => Array.from(s.options).some((o) => /请选择在架套餐/.test(o.textContent)))[0];
    check('[B12] 找到发放套餐下拉', !!grantSel);
    B.setSelect(grantSel, '4');
    await B.tick(30);
    B.click(B.byText('button', '发放套餐'));
    await B.tick(140);
    const grantReq = B.requests.filter((r) => r.opt === 'package_grant').pop();
    check('[B13] 发放提交 opt=package_grant&uid=11&package_id=4',
        !!grantReq && grantReq.params.get('uid') === '11' && grantReq.params.get('package_id') === '4',
        grantReq ? grantReq.params.toString() : '无请求');
    check('[B14] 发放后重新拉取持包列表',
        B.requests.filter((r) => r.opt === 'packages').length >= 2);

    // 移除持包
    B.click(B.byText('button', '移除'));
    await B.confirmYes();
    const rmReq = B.requests.filter((r) => r.opt === 'package_delete').pop();
    check('[B15] 移除持包提交 opt=package_delete&id=91',
        !!rmReq && rmReq.params.get('id') === '91', rmReq ? rmReq.params.toString() : '无请求');

    /* ══════════════ C. 新增页 ══════════════ */
    console.log('\n[C] 用户新增页');
    const C = makeDom({
        html: EDIT_HTML,
        cfg: { apiUrl: '/console/m/swa_meeting/user' },
        fetchData: (opt) => (opt === 'update' ? 77 : {})
    });
    C.w.eval(read('public/assets/js/console/vue3/user-edit-1.0.2.js'));
    await C.tick(140);

    check('[C1] 新增页不渲染持包区块', C.w.document.body.textContent.indexOf('会议套餐') < 0);
    check('[C2] 新增页不请求 opt=packages', !C.requests.some((r) => r.opt === 'packages'));
    check('[C3] 新增页无 VIP 之外的额度输入（额度/赠送额度仅编辑可见）',
        C.qa('input[type=number]').length === 0);

    const cAvatar = C.q('img[alt="头像"]');
    check('[C9] 新增页头像默认占位图（不请求外部图片）',
        !!cAvatar && /^data:image\/svg\+xml/.test(cAvatar.getAttribute('src') || ''),
        cAvatar ? 'src=' + String(cAvatar.getAttribute('src')).slice(0, 40) : '未找到头像');

    // 只填昵称 → 拦截
    C.setInput(C.q('input[maxlength="32"]'), '新用户');
    await C.tick(30);
    C.click(C.byText('button', '保存'));
    await C.tick(100);
    check('[C4] 缺手机号与邮箱时拦截保存', C.requests.filter((r) => r.opt === 'update').length === 0);

    // 填手机号 → 保存
    C.setInput(C.q('input[type=tel]'), '13700000003');
    await C.tick(30);
    const pwd = C.q('input[placeholder*="8 位"]');
    if (pwd) C.setInput(pwd, 'abc12345');
    await C.tick(30);
    C.click(C.byText('button', '保存'));
    await C.tick(160);
    const newPost = C.requests.filter((r) => r.opt === 'update').pop();
    check('[C5] 新增提交 row[mobile]', !!newPost && newPost.params.get('row[mobile]') === '13700000003',
        newPost ? 'row[mobile]=' + newPost.params.get('row[mobile]') : '无请求');
    check('[C6] 新增提交 row[password]', !!newPost && newPost.params.get('row[password]') === 'abc12345');
    check('[C7] 新增不带 id', !!newPost && (newPost.params.get('id') === '' || newPost.params.get('id') === null));
    check('[C8] 新增提交 row[status]=1（默认启用）', !!newPost && newPost.params.get('row[status]') === '1',
        newPost ? 'row[status]=' + newPost.params.get('row[status]') : '无请求');
    check('[C10] 未选头像时 row[avatar] 为空（由后端回落到默认头像）',
        !!newPost && newPost.params.get('row[avatar]') === '',
        newPost ? 'row[avatar]=' + newPost.params.get('row[avatar]') : '无请求');

    console.log('\n' + '─'.repeat(70));
    console.log('结果: ' + pass + ' 通过 / ' + fail + ' 失败');
    process.exit(fail ? 1 : 0);
})().catch((e) => {
    console.error('测试异常：', e);
    process.exit(1);
});
