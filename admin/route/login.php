<?php

/**
 * DouPHP®
 * ------------------------------------------------------------------------------------
 * Copyright (c) 2013-2026 漳州豆壳网络科技有限公司 (DouCo® Co.,Ltd.)
 *
 * 本软件基于 MIT 协议开源发布，完整协议文本见项目根目录 LICENSE 文件。
 * 网站地址：http://www.douphp.com
 * ------------------------------------------------------------------------------------
 * Author: DouCo Co.,Ltd.
 * Release Date: 2026-09-08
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
