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

namespace Dou\Admin\Service\Cache;

use Dou\Core\Service\BaseService;
use Dou\Core\Support\FileHelper;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台缓存目录清理（扩展点：后续可在此增加还原等操作）。
 */
class CacheClearService extends BaseService
{
    /**
     */
    public function __construct()
    {
    }

    /**
     * 删除缓存目录（及子目录内容）。
     *
     * @param string $dir
     * @return void
     */
    public function clearCache($dir)
    {
        FileHelper::delDir($dir, true);
    }
}
