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
 * product 接口端声明式路由
 *
 * 声明 /api/?route=product[/...] 形态下的商品 API 映射：
 *   - 主控制器 ProductController：index（列表）/ show（product/{id}）/ attribute_list
 *   - 子控制器 WorkController（核销端，sub='work'）：index / add / edit / upload（保留 action-style）；store(POST product/work) / update(PUT product/work/{id}) / destroy(DELETE product/work/{id})
 */

use Dou\Api\Controller\Product\ProductController;
use Dou\Api\Controller\Product\WorkController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::name('api.')->group(function () {
    Route::resource('product', ProductController::class)
        ->only(array('index', 'show'))
        ->get(array('attribute_list'));

    Route::group('product', WorkController::class)
        ->prefix('product/work')
        ->sub('work')
        ->get(['index', 'add', 'edit'])
        ->post(['upload']);

    Route::resource('product', WorkController::class)
        ->prefix('product/work')
        ->sub('work')
        ->only(['store', 'update', 'destroy']);
});
