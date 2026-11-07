/**
 * 用 jsdom 真实 DOM + 真实 vue.min.js 编译会议页 #app 模板
 * 能抓到「假 DOM 测不出」的表达式语法错误（如 unquoted empty-cell）
 *
 * 2.0 追加（SM-009）：
 *  - 真实挂载应用 + 派发点击：验证「单击宫格 → 右下角麦克风/摄像头角标显隐」
 *  - 按钮门控：语音会议显示【全员静音】、视频会议显示【成员管理】
 */
const fs = require('fs');
const path = require('path');
// jsdom 按候选路径解析：测试环境不固定，找不到就提示装依赖
const { JSDOM } = (function () {
    const candidates = ['/tmp/node_modules/jsdom', '/tmp/wbtest/node_modules/jsdom', 'jsdom'];
    for (const c of candidates) {
        try { return require(c); } catch (e) { /* 试下一个 */ }
    }
    throw new Error('未找到 jsdom，请先执行：mkdir -p /tmp/wbtest && cd /tmp/wbtest && npm i jsdom');
})();

const ADDON = '/Users/shenwa/dev/qingframe/addons/swa_meeting';
const dom = new JSDOM('<!DOCTYPE html><html><body></body></html>', { pretendToBeVisual: true, url: 'http://localhost/' });
global.window = dom.window;
global.document = dom.window.document;
global.navigator = dom.window.navigator;
const Vue = require(path.join(ADDON, 'public/assets/js/vue.min.js'));
global.Vue = Vue;            // 应用 JS 以裸全局 Vue 引用（浏览器里 vue.min.js 会挂 window.Vue）
window.Vue = Vue;

function read(p) { return fs.readFileSync(path.join(ADDON, p), 'utf8'); }
function crudRender(blade) {
    let s = blade;
    s = s.replace(/@include\('swa_meeting::entry\.partials\._([a-z_]+)'\)/g, (m, name) => crudRender(read(`views/entry/partials/_${name}.blade.php`)));
    s = s.replace(/\{\{[^}]+\}\}/g, 'PLACEHOLDER');
    s = s.replace(/@php\([^)]*\)/g, '').replace(/@php[\s\S]*?@endphp/g, '');
    s = s.replace(/@(if|endif|foreach|endforeach|empty|endempty)\b[^\n]*\n?/g, '');
    s = s.replace(/\{\{--[\s\S]*?--\}\}/g, '');
    s = s.replace(/@@/g, '@');
    return s;
}

const html = crudRender(read('views/entry/room_meeting.blade.php'));
const m = html.match(/<div id="app"[\s\S]*?>/);
const start = html.indexOf(m[0]) + m[0].length;
let depth = 1, i = start;
while (i < html.length && depth > 0) {
    const open = html.indexOf('<div', i);
    const close = html.indexOf('</div', i);
    if (close === -1) break;
    if (open !== -1 && open < close) { depth++; i = open + 4; }
    else { depth--; i = close + 5; }
}
const appHtml = html.slice(start, i - 5);
console.log('#app 内容长度:', appHtml.length);

const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
function check(name, ok, extra) {
    if (ok) { pass++; console.log('  ✓ ' + name); }
    else { fail++; console.log('  ✗ ' + name + (extra !== undefined ? '  → ' + JSON.stringify(extra) : '')); }
}

async function interactionTests() {
    console.log('\n── 交互测试（真实挂载 + 派发点击）──');
    // 环境桩：TRTC join 挂起（phase 停在 connecting，不影响 DOM 渲染与交互）
    global.window.__MEETING_CONFIG__ = {
        roomId: 1, userId: 'me', isAudioOnly: false, isAdmin: true, adminUserid: 'me',
        sdkAppId: 1, userSig: 'x', roomTitle: '测试会议', user: { token: '' }
    };
    global.TRTC = {
        createClient: () => ({ on() {}, join: () => new Promise(() => {}) }),
        createStream: () => { throw new Error('not needed'); }
    };

    // 重建干净的 #app DOM 并真实挂载应用 JS
    document.body.innerHTML = '<div id="app">' + appHtml + '</div>';
    const js = read('public/assets/js/meeting/room-meeting-1.0.8.js');
    new Function('require', js)(require);
    const vm = window.vm;
    check('应用真实挂载（window.vm 就绪）', !!vm && typeof vm.onCellClick === 'function');

    // 放入一个参会者（自己），宫格渲染出真实格子
    vm.audioUsers.push({ userid: 'me', nickname: '我', avatar: '', isAdmin: true, speaking: false, micMuted: false });
    vm.myUserId = 'me';
    await sleep(100);
    const cell = document.getElementById('remote_vid_me');
    check('宫格格子渲染出真实成员（remote_vid_me）', !!cell);
    if (!cell) return;

    const cellEl = cell.closest ? cell.closest('.grid-cell') : cell.parentNode;
    const badge = cellEl.querySelector('.cell-mic');
    const camBadge = cellEl.querySelector('.cell-camoff');
    check('右下角麦克风角标默认显示', !!badge && badge.style.display !== 'none');
    check('右下角摄像头角标渲染（默认跟随 micHidden+camOff）', !!camBadge);

    // 单击宫格 → 260ms 后角标隐藏
    cellEl.dispatchEvent(new window.Event('click', { bubbles: true }));
    await sleep(400);
    check('单击宫格后角标隐藏（display:none）', badge.style.display === 'none',
          { display: badge.style.display, hidden: vm.micBadgeHidden });
    check('micBadgeHidden 已标记', vm.micBadgeHidden['me'] === true);

    // 再单击 → 角标恢复
    cellEl.dispatchEvent(new window.Event('click', { bubbles: true }));
    await sleep(400);
    check('再次单击宫格后角标恢复显示', badge.style.display !== 'none');

    // 按钮门控：视频会议显示成员管理、无全员静音
    const labels = () => Array.from(document.querySelectorAll('.controls .btn-label')).map(e => e.textContent.trim());
    check('视频会议：显示【成员管理】、无【全员静音】', labels().includes('成员管理') && !labels().includes('全员静音'), labels());

    vm.isAudioOnly = true;
    await sleep(100);
    check('语音会议：恢复【全员静音】、隐藏【成员管理】', labels().includes('全员静音') && !labels().includes('成员管理'), labels());

    // 空格子点击弹邀请层（宫格未满 2x2）
    vm.isAudioOnly = false;
    vm.gridRows = 2; vm.gridCols = 2;   // 模拟 _doUpdateLayout 已算好的 2x2 宫格
    await sleep(100);
    const emptyCell = document.querySelector('.grid-cell.empty-cell');
    check('宫格未满渲染加号占位空格', !!emptyCell);
    if (emptyCell) {
        emptyCell.dispatchEvent(new window.Event('click', { bubbles: true }));
        await sleep(400);   // 走 onCellClick 空格分支（无 260ms 定时器，但等待双击窗口）
        check('点击空格弹出邀请入会弹层', vm.sharePanel === true, { sharePanel: vm.sharePanel });
    }

    // 成员管理弹层（视频会议）：底部弹出结构完整
    vm.showMemberManage = true;
    await sleep(100);
    const mmOverlay = document.querySelector('.mm-overlay');
    check('成员管理弹层渲染（mm-overlay 底部弹出）', !!mmOverlay && mmOverlay.style.display !== 'none');
    if (mmOverlay) {
        check('成员管理弹层含 handle/列表/底部按钮', !!mmOverlay.querySelector('.handle')
              && !!mmOverlay.querySelector('.mm-panel-body .mm-row')
              && Array.from(mmOverlay.querySelectorAll('.mm-btn')).length === 2);
    }
}

(async function() {
    let compileOk = false;
    try {
        // 必须包一层根元素：多根模板 Vue 只编译第一个（会导致漏检）
        const res = Vue.compile('<div id="app">' + appHtml + '</div>');
        const src = res.render.toString();
        const isNoop = /\{\}\s*$/.test(src) && src.length < 40;   // 生产版吞错后的空 render
        console.log('✓ Vue 模板编译通过（真实 DOM + 单根包裹），staticRenderFns:', res.staticRenderFns.length,
                    'render长度:', src.length, isNoop ? '⚠️ render 是空函数（表达式有语法错误被吞）' : '');
        compileOk = !isNoop;
    } catch (e) {
        console.log('✗ Vue 模板编译失败（真实浏览器同样会挂）:');
        console.log(String(e.message).split('\n').slice(0, 12).join('\n'));
    }

    if (compileOk) {
        try {
            await interactionTests();
        } catch (e) {
            fail++;
            console.log('  ✗ 交互测试异常: ' + (e && e.message));
        }
    }

    console.log('\n结果: ' + pass + ' 通过 / ' + fail + ' 失败');
    process.exit((fail || !compileOk) ? 1 : 0);
})();
