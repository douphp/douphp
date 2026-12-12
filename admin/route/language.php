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
 * language 后台声明式路由
 *
 * 声明 ?route=language[/<sub>]/<action> 形态：多语言主控制器（含 system 系统语言）+ Value 词条
 * 子控制器。
 */

use Dou\Admin\Controller\Language\DraftController;
use Dou\Admin\Controller\Language\LanguageController;
use Dou\Admin\Controller\Language\ValueController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::name('admin.')->compositeModule()->group(function () {
    Route::resource('language', LanguageController::class)
        ->get(['system']);

    Route::group('language', ValueController::class)
        ->prefix('language/value')
        ->sub('value')
        ->get(['index'])
        ->post(['store', 'value']);

    Route::group('language', DraftController::class)
        ->prefix('language/draft')
        ->sub('draft')
        ->root('__noop__')
        ->post(array('upload', 'release'));
});
