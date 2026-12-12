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
 * metadata 后台声明式路由
 *
 * 扩展字段定义管理采用标准资源形态（与 article 一致）：
 *   - 列表：metadata/fields（旧入口，现由设置页 Tab 进入）与 metadata（资源 index）
 *   - 新建：metadata/create（GET）/ metadata（POST store）
 *   - 编辑：metadata/{id}/edit（GET）/ metadata/{id}（PUT update）
 *   - 删除：metadata/{id}（DELETE destroy，经 #dou-delete-form 方法伪装提交）
 */

use Dou\Admin\Controller\Metadata\DraftController;
use Dou\Admin\Controller\Metadata\MetadataController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::name('admin.')->group(function () {
    Route::resource('metadata', MetadataController::class)
        ->get(['fields']);

    Route::group('metadata', DraftController::class)
        ->prefix('metadata/draft')
        ->sub('draft')
        ->root('__noop__')
        ->post(array('upload', 'release'));
});
