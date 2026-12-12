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
 * product 后台声明式路由
 *
 * 声明 ?route=product[/<action>] 与 ?route=product/category[/<action>] 形态下的后台动作映射：
 *   - ProductController：标准 CRUD + 额外动作 thumb / model / action
 *   - 子控制器 CategoryController（sub='category'）：标准 CRUD
 */

use Dou\Admin\Controller\Product\CategoryController;
use Dou\Admin\Controller\Product\ProductController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::name('admin.')->compositeModule()->group(function () {
    Route::resource('product', ProductController::class)
        ->post(['thumb', 'model', 'action', 'import_execl', 'quick_edit']);

    Route::resource('product', CategoryController::class)
        ->prefix('product/category')
        ->sub('category');
});
