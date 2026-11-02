<?php

namespace Addons\feedback\app\Services;

use Addons\feedback\app\Models\FeedbackMessage;

/**
 * 留言板反馈业务服务类
 * 说明：静态服务类仅接收参数并返回结果，不直接操作请求、Session 等外部状态。
 */
final class FeedbackService
{
    const STATUS_PENDING = 0;   // 待处理
    const STATUS_REPLIED = 1;   // 已回复
    const STATUS_IGNORED = 2;   // 已忽略

    /**
     * 分页获取留言列表
     * @param int $uniacid 平台ID
     * @param array $filters 过滤条件（status、keyword）
     * @param int $page 页码
     * @param int $perPage 每页条数
     * @return array [list, total]
     */
    public static function getList($uniacid, $filters = [], $page = 1, $perPage = 15)
    {
        $query = FeedbackMessage::query()->where('uniacid', $uniacid);

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', intval($filters['status']));
        }
        if (!empty($filters['keyword'])) {
            $keyword = trim($filters['keyword']);
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('content', 'like', "%{$keyword}%")
                  ->orWhere('nickname', 'like', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $list  = $query->orderBy('id', 'desc')
                       ->forPage($page, $perPage)
                       ->get();

        return [$list, $total];
    }

    /**
     * 获取单条留言
     * @param int $uniacid 平台ID
     * @param int $id 留言ID
     * @return FeedbackMessage|null
     */
    public static function getDetail($uniacid, $id)
    {
        return FeedbackMessage::query()
            ->where('uniacid', $uniacid)
            ->where('id', $id)
            ->first();
    }

    /**
     * 创建留言
     * @param int $uniacid 平台ID
     * @param array $data 留言数据
     * @return FeedbackMessage|false
     */
    public static function create($uniacid, $data)
    {
        $message = new FeedbackMessage();
        $message->uniacid    = $uniacid;
        $message->uid        = intval($data['uid'] ?? 0);
        $message->nickname   = trim($data['nickname'] ?? '');
        $message->mobile     = trim($data['mobile'] ?? '');
        $message->title      = trim($data['title'] ?? '');
        $message->content    = trim($data['content'] ?? '');
        $message->status     = self::STATUS_PENDING;
        $message->createtime = time();

        if (empty($message->title) && empty($message->content)) {
            return false;
        }

        return $message->save() ? $message : false;
    }

    /**
     * 回复留言
     * @param int $uniacid 平台ID
     * @param int $id 留言ID
     * @param string $reply 回复内容
     * @param int $replyUid 回复管理员ID
     * @return bool
     */
    public static function reply($uniacid, $id, $reply, $replyUid = 0)
    {
        $message = self::getDetail($uniacid, $id);
        if (!$message) {
            return false;
        }
        $message->reply      = trim($reply);
        $message->reply_uid  = intval($replyUid);
        $message->status     = self::STATUS_REPLIED;
        $message->reply_time = time();
        return $message->save();
    }

    /**
     * 删除留言
     * @param int $uniacid 平台ID
     * @param int $id 留言ID
     * @return bool
     */
    public static function remove($uniacid, $id)
    {
        return FeedbackMessage::query()
            ->where('uniacid', $uniacid)
            ->where('id', $id)
            ->delete() > 0;
    }
}
