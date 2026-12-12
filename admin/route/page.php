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
 * page 后台声明式路由
 *
 * 声明 ?route=page[/<action>] 形态：单页 CRUD + 可视化编辑 visualize / 清空编辑 visualize_clear。
 * 名前缀使用 'admin.page' 以避免与前台 page meta 规则冲突（前台 page 用 module_fixed='page' 路由）。
 */

use Dou\Admin\Controller\Page\PageController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::resource('page', PageController::class)
    ->name('admin.')
    ->post(['visualize', 'visualize_clear']);
