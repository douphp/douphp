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
