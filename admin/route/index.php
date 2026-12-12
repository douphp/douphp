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
 * index 后台声明式路由
 *
 * 首页 route('admin.index') 与 API 端一致，pattern 为 index；开启伪静态出站 /admin/index，
 * 关闭时为 index.php?route=index。入站 ?route= 为空时仍由 BackendDeclaredMatcher 回落 index。
 * POST 子动作为 index/clear_cache、index/close_quick_start、index/delete_install。
 * GET 子动作 index/update_number、index/cloud_health 分别刷新更新角标、云服务连通状态。
 */

use Dou\Admin\Controller\Index\IndexController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::name('admin.')->group(function () {
    Route::get('index', IndexController::class, 'index', 'index');
    // 与后台首页一致，所有已登录管理员都可读取云服务状态。
    Route::get('index/cloud_health', IndexController::class, 'cloud_health', 'index')
        ->withoutMiddleware(['permission']);

    Route::group('index', IndexController::class)
        ->prefix('index')
        ->get(['update_number'])
        ->post(['clear_cache', 'close_quick_start', 'delete_install']);
});
