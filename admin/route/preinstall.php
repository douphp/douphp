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
 * preinstall 后台声明式路由
 *
 * 声明 ?route=preinstall/<slug> 形态：GET = 预置模块详情页，DELETE = 隐藏预置项
 * （删除 storage/install/preinstall/<slug>.php 标识文件）。
 * 显式全名（与 admin.geo.cron 同款），不依赖 name 组前缀叠加。
 */

use Dou\Admin\Controller\Preinstall\PreinstallController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::get('preinstall/{slug}', PreinstallController::class, 'show', 'preinstall', 'admin.preinstall.show', array('slug' => '[A-Za-z0-9_\-]+'));
Route::delete('preinstall/{slug}', PreinstallController::class, 'remove', 'preinstall', 'admin.preinstall.remove', array('slug' => '[A-Za-z0-9_\-]+'));
