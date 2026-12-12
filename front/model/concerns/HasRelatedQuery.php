<?php

/**
 * DouPHP®
 * ------------------------------------------------------------------------------------
 * 版权所有 2013-2026 漳州豆壳网络科技有限公司，并保留所有权利。
 * 网站地址: http://www.douphp.com
 * ------------------------------------------------------------------------------------
 * 这不是一个自由软件！您只能在遵守授权协议前提下对程序代码进行修改和使用；不允许对程序代码以任何形式任何目的的再发布。
 * 授权协议: http://www.douphp.com/license.html
 * ------------------------------------------------------------------------------------
 * Author: DouCo® Co.,Ltd.
 * Release Date: 2026-12-12
 */

namespace Dou\Front\Model\Concerns;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 同分类随机相关推荐（终结型静态门面）：published + with('category') + filterByCategory + RAND() + limit。
 *
 * 需要会员视图（如 Product 的 sale_price / favorites）的子类追加 $userId 参数并覆写本方法、
 * 在链中插入 forUser($userId)；参考 Product::related()。
 *
 * 详情页调用时传 $excludeId = 当前记录 id，避免随机推荐命中当前条目本身；列表页保持不传。
 *
 * 返回前必须经 toArray()：多语言只能在 Model::toArray() 中应用，直接传集合会绕过翻译。
 */
trait HasRelatedQuery
{
    /**
     * 同分类随机相关推荐。
     *
     * @param int|string $catId 分类 ID（精确单分类经 filterByCategory 子树展开）
     * @param int $number limit
     * @param int $excludeId 需排除的记录 ID（0 = 不排除）
     * @return array
     */
    public static function related($catId, $number = 4, $excludeId = 0)
    {
        $query = static::published()
            ->with('category')
            ->filterByCategory($catId);
        if ((int) $excludeId > 0) {
            $query->where('id', '<>', (int) $excludeId);
        }

        return $query->order('RAND()')
            ->limit((int) $number)
            ->get()
            ->toArray();
    }
}
