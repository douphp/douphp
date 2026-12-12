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

namespace Dou\Install\Foundation\Context;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * install 运行上下文：在 Init / Router / Controller 之间传递。
 *
 * 安装阶段尚未连接数据库，不持有 Connection；DB 相关操作由
 * {@see \Dou\Install\Service\DatabaseInstallService} 内部按需建立。
 */
class InstallContext
{
    /** @var \Dou\Core\Web\Template\DouView DouView 模板引擎实例 */
    public $view;

    /** @var \Dou\Core\Foundation\Csrf\CsrfManager token 工具（仅 generate/token/verify） */
    public $csrf;

    /** @var array 语言串 */
    public $lang = array();
}
