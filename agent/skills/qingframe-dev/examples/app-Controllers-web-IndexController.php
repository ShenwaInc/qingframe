<?php

namespace Addons\feedback\app\Controllers\web;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Addons\feedback\app\Services\FeedbackService;

class IndexController extends Controller
{
    public $moduleSite;
    public $moduleConfig;
    public $uniacid;
    public $moduleName;

    /**
     * 留言列表（后台首页）
     */
    public function main(Request $request)
    {
        global $_W;
        $uniacid = $_W['uniacid'] ?? 0;

        $filters = [
            'status'  => $request->input('status', ''),
            'keyword' => $request->input('keyword', ''),
        ];
        $page = max(1, intval($request->input('page', 1)));
        list($list, $total) = FeedbackService::getList($uniacid, $filters, $page, 15);

        // 前台入口（供后台「访问前台 / 复制链接 / 二维码」使用）
        // 注意：murl 第 4 个参数 $addhost=true 时返回完整 URL（含域名），
        // 用于复制、转发、扫码等需要完整可访问地址的场景。
        // 平台 ID i 由 murl 内部自动追加（$_W['uniacid']），无需显式传参。
        $appUrl = murl('m/feedback/message', [], true, true);

        return $this->moduleView('web.index', [
            'title'     => '留言板反馈',
            'list'      => $list,
            'total'     => $total,
            'page'      => $page,
            'filters'   => $filters,
            'detailUrl' => wurl('m/feedback/detail'),
            'removeUrl' => wurl('m/feedback/remove'),
            'appUrl'    => $appUrl,
        ]);
    }

    /**
     * 留言详情与回复
     */
    public function detail(Request $request)
    {
        global $_W;
        $uniacid = $_W['uniacid'] ?? 0;
        $id = intval($request->input('id', 0));

        $message = FeedbackService::getDetail($uniacid, $id);
        if (!$message) {
            return $this->message('留言不存在', wurl('m/feedback'), 'error');
        }

        return $this->moduleView('web.detail', [
            'title'    => '留言详情',
            'message'  => $message,
            'backUrl'  => wurl('m/feedback'),
            'replyUrl' => wurl('m/feedback/reply'),
        ]);
    }

    /**
     * 回复留言（POST）
     */
    public function reply(Request $request)
    {
        global $_W;
        $uniacid = $_W['uniacid'] ?? 0;
        $id = intval($request->input('id', 0));
        $reply = $request->input('reply', '');

        if (empty($reply)) {
            return $this->message('回复内容不能为空', '', 'error');
        }

        $ok = FeedbackService::reply($uniacid, $id, $reply, intval($_W['uid'] ?? 0));
        if (!$ok) {
            return $this->message('留言不存在或回复失败', '', 'error');
        }

        return $this->message('回复成功', wurl('m/feedback/detail', ['id' => $id]), 'success');
    }

    /**
     * 删除留言（POST）
     */
    public function remove(Request $request)
    {
        global $_W;
        $uniacid = $_W['uniacid'] ?? 0;
        $id = intval($request->input('id', 0));

        $ok = FeedbackService::remove($uniacid, $id);
        if (!$ok) {
            return $this->message('删除失败，留言不存在', '', 'error');
        }

        return $this->message('删除成功', wurl('m/feedback'), 'success');
    }
}
