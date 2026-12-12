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

namespace Dou\Install\Controller;

use Dou\Install\Foundation\Context\InstallContext;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 安装已锁定：提示删除 storage/state/install.lock 后再重新安装。
 */
class LockController
{
    /** @var InstallContext */
    private $ctx;

    public function __construct(InstallContext $ctx)
    {
        $this->ctx = $ctx;
    }

    /**
     * @return void
     */
    public function index()
    {
        $title = $this->ctx->lang['douphp'] . ' &rsaquo; ' . $this->ctx->lang['lock'];
        $this->ctx->view->assign('title', $title);
        $this->ctx->view->display('install_lock.htm');
    }
}
