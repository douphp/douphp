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
 * login 后台声明式路由
 *
 * 声明 ?route=login[/<action>] 形态：后台登录 / 登出 / 找回密码全流程。
 *
 * 登录、找回页可匿名访问，表单提交保留 CSRF 校验。
 */

use Dou\Admin\Controller\Login\LoginController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::name('admin.')->group(function () {
    Route::group('login', LoginController::class)
        ->prefix('login')
        ->withoutMiddleware(['auth', 'permission', 'workspace'])
        ->get(['index', 'password_reset'])
        ->post(['logout', 'password_reset_post']);

    Route::post('login/post', LoginController::class, 'post', 'login')
        ->withoutMiddleware(['auth', 'permission', 'workspace']);
});
