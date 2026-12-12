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
 * 列表项 url accessor：route($module . '.show', ['id' => $id])，模块名取自宿主表名。
 *
 * 使用方须把 'url' 列入 $appends（无对应原始字段）。
 */
trait HasUrlAccessor
{
    /**
     * 详情页 URL。
     *
     * @return string
     */
    public function getUrlAttribute()
    {
        return route($this->getTable() . '.show', array('id' => (int) $this->getKey()));
    }
}
