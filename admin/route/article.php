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
 * article 后台声明式路由
 *
 * 声明 ?route=article[/<action>] 与 ?route=article/category[/<action>] 形态下的后台动作映射：
 *   - ArticleController：标准 CRUD + 批量动作 action
 *   - 子控制器 CategoryController（sub='category'）：标准 CRUD
 */

use Dou\Admin\Controller\Article\ArticleController;
use Dou\Admin\Controller\Article\CategoryController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::name('admin.')->compositeModule()->group(function () {
    Route::resource('article', ArticleController::class)
        ->post(['action', 'quick_edit']);

    Route::resource('article', CategoryController::class)
        ->prefix('article/category')
        ->sub('category');
});
