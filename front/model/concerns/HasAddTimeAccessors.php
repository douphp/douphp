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

use Dou\Core\Support\Util;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * created_at 派生 accessor：短日期（m-d）与日期分段（ymd / y / m / d）。
 *
 * 使用方须把 'add_time_short' / 'time' 列入 $appends。
 */
trait HasAddTimeAccessors
{
    /**
     * 短日期（m-d）。
     *
     * @return string
     */
    public function getAddTimeShortAttribute()
    {
        $ts = Util::toTimestamp($this->getRawAttribute('created_at'));

        return $ts !== null ? date('m-d', $ts) : '';
    }

    /**
     * 日期分段（年月日）。
     *
     * @return array
     */
    public function getTimeAttribute()
    {
        $ts = Util::toTimestamp($this->getRawAttribute('created_at'));

        return $ts !== null ? Util::toDateParts($ts) : array();
    }
}
