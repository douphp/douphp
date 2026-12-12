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

/**
 * site_home 后台声明式路由
 *
 * 声明 ?route=site_home 形态：网站首页可视化编辑入口。模块名按 admin/init/route.php 与
 * SiteHomeController 一致取 'site_home'（含下划线）。
 */

use Dou\Admin\Controller\SiteHome\SiteHomeController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::group('site_home', SiteHomeController::class)->name('admin.')
    ->prefix('site_home')
    ->get(['index']);
