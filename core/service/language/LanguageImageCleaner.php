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

namespace Dou\Core\Service\Language;

use Dou\Core\Support\LanguageValuePurger;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 语言图片附件回收：只删除确属该模块/记录、且已无语言行引用的文件号。
 */
class LanguageImageCleaner
{
    /**
     * @param string $module
     * @param int $itemId
     * @param array $numbers
     * @return void
     */
    public static function purge($module, $itemId, array $numbers)
    {
        LanguageValuePurger::reclaimImages($module, $itemId, $numbers);
    }
}
