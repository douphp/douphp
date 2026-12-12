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
 * 支付回调声明式路由（公开 webhook，靠第三方验签鉴权）。
 */

use Dou\Api\Controller\Pay\PaymentNotifyController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::name('api.')->group(function () {
    Route::post(
        'pay/{plugin_id}/notify',
        PaymentNotifyController::class,
        'notify',
        'pay',
        'api.pay.notify',
        array('plugin_id' => '[a-zA-Z][a-zA-Z0-9_-]{0,29}')
    );
});
