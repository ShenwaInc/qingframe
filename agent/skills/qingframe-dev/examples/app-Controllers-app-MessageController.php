<?php

namespace Addons\feedback\app\Controllers\app;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Addons\feedback\app\Services\FeedbackService;

class MessageController extends Controller
{
    public $moduleSite;
    public $moduleConfig;
    public $uniacid;
    public $moduleName;

    /**
     * 前台留言提交表单（GET 展示表单，POST 提交）
     * 注意：入口方法命名为 main()（框架默认方法），使 /app/m/feedback/message 可直接访问，
     * 无需在 URL 中补全方法名。
     */
    public function main(Request $request)
    {
        global $_W;
        $uniacid = $_W['uniacid'] ?? 0;

        // POST 提交留言
        if ($request->isMethod('post')) {
            $data = [
                'uid'      => intval($_W['uid'] ?? 0),
                'nickname' => $request->input('nickname', ''),
                'mobile'   => $request->input('mobile', ''),
                'title'    => $request->input('title', ''),
                'content'  => $request->input('content', ''),
            ];

            if (empty($data['title']) || empty($data['content'])) {
                return $this->message('请填写留言标题和内容', '', 'error');
            }

            $message = FeedbackService::create($uniacid, $data);
            if (!$message) {
                return $this->message('留言提交失败，请重试', '', 'error');
            }

            return $this->message('留言提交成功，感谢您的反馈！', murl('m/feedback/message'), 'success');
        }

        return $this->moduleView('app.form', [
            'title'     => '意见反馈',
            'submitUrl' => murl('m/feedback/message'),
        ]);
    }

    /**
     * 我的留言列表（前台）
     */
    public function my(Request $request)
    {
        global $_W;
        $uniacid = $_W['uniacid'] ?? 0;
        $uid = intval($_W['uid'] ?? 0);

        $filters = [];
        $page = max(1, intval($request->input('page', 1)));
        list($list, $total) = FeedbackService::getList($uniacid, $filters, $page, 10);

        return $this->moduleView('app.list', [
            'title' => '我的留言',
            'list'  => $list,
            'total' => $total,
        ]);
    }
}
