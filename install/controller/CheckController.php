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
use Dou\Install\Service\EnvironmentCheckService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 环境检测：列出系统信息与目录可写性。
 */
class CheckController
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
        $service = new EnvironmentCheckService($this->ctx->lang);

        $sys_info = $service->collectSystemInfo();
        $info = $service->collectWriteableInfo();

        $php_ok = !empty($sys_info['php_ok']);
        $block_next = !empty($info['no_write']) || !$php_ok;

        $title = $this->ctx->lang['douphp'] . ' &rsaquo; ' . $this->ctx->lang['check'];

        $this->ctx->view->assign('title', $title);
        $this->ctx->view->assign('sys_info', $sys_info);
        $this->ctx->view->assign('writeable', $info['writeable']);
        $this->ctx->view->assign('no_write', $info['no_write']);
        $this->ctx->view->assign('php_ok', $php_ok);
        $this->ctx->view->assign('block_next', $block_next);
        $this->ctx->view->display('check.htm');
    }
}
