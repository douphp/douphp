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
 * page 单页模块声明式路由
 *
 * 按当前选中 page 风格规则展开为 declared 条目（详情仅一种动作 show）。
 * 风格选项包括 suffix（{slug}.html）、prefixed（page/{slug}）、id（page/{id:\d+}）等，
 * 实际生效形态以 site.route_page 配置为准。控制器：PageController::show。
 */

use Dou\Core\Web\Routing\Route;
use Dou\Front\Controller\Page\PageController;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::page(PageController::class);
