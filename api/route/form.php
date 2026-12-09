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
 * form 接口端声明式路由
 *
 * 声明 /api/?route=form[/...] 的表单 API：
 *   - FormController：index / show（form/{id}）/ submit
 */

use Dou\Api\Controller\Form\FormController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::resource('form', FormController::class)
    ->name('api.')
    ->only(array('index', 'show'))
    ->post(array('submit'));

Route::get('form/{id}/captcha', FormController::class, 'captcha', 'form', 'api.form.captcha');
