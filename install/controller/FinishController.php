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
use Dou\Install\Service\FinishService;
use Dou\Install\Service\InstallLockService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 完成页：生成 storage/state/install.lock，渲染成功页。
 *
 * 模块账本已在安装阶段从 install/data/module.php 复制，不在此处理。
 *
 * 写入安装锁后，Router 的下次请求都会强制走 LockController；此处先把页面渲染
 * 完成再返回，避免用户被锁页拦截。
 */
class FinishController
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
        $service = new FinishService(new InstallLockService());
        $service->finalize();

        $title = $this->ctx->lang['douphp'] . ' &rsaquo; ' . $this->ctx->lang['finish_title'];
        $username = isset($_SESSION['username']) ? (string) $_SESSION['username'] : '';

        $this->ctx->view->assign('title', $title);
        $this->ctx->view->assign('username', $username);
        $this->ctx->view->display('finish.htm');
    }
}
