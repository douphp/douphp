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
 * backup 后台声明式路由
 *
 * 声明 ?route=backup[/<action>] 形态：数据库备份（备份 / 还原 / 导入 / 下载 / 删除）。
 * backup / import 使用 any：首屏 POST 提交与 dou_msg 续传 GET 共用同一路由名。
 */

use Dou\Admin\Controller\Backup\BackupController;
use Dou\Core\Web\Routing\Route;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::group('backup', BackupController::class)->name('admin.')
    ->prefix('backup')
    ->get(['index', 'restore', 'down'])
    ->any(['backup', 'import'])
    ->delete(['destroy']);
