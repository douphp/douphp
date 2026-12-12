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

namespace Dou\Admin\Model\Concerns;

use Dou\Core\Orm\Builder;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台列表排序 concern。
 *
 * 只接受调用方显式传入的字段白名单，公共层不维护任何模块清单。
 * 未指定排序或字段不在白名单内时，回退到按添加顺序（id DESC）排序。
 */
trait SortableList
{
    /**
     * 解析列表排序 SQL。
     *
     * @param string $field
     * @param string $order
     * @param array $allowed
     * @param string $default
     * @return string
     */
    public static function resolveListOrder($field, $order, array $allowed, $default = 'id DESC')
    {
        $field = is_string($field) ? trim($field) : '';
        $order = is_string($order) ? strtolower(trim($order)) : '';

        if ($field === '' || !in_array($field, $allowed, true)) {
            return $default;
        }

        $sql = $field . ' ' . ($order === 'desc' ? 'DESC' : 'ASC');
        if ($field !== 'id') {
            $sql .= ', id DESC';
        }

        return $sql;
    }

    /**
     * 列表排序作用域。
     *
     * @param Builder $query
     * @param string $field
     * @param string $order
     * @param array $allowed
     * @return Builder
     */
    public function scopeApplyListOrder(Builder $query, $field = '', $order = '', array $allowed = array())
    {
        return $query->order(self::resolveListOrder($field, $order, $allowed));
    }
}
