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
 * file 前台声明式路由
 *
 * 通用文件上传能力，与业务模块无关，统一要求登录态（auth_modes['file'] = 'required'）：
 *   - file/box     上传并按 prefix 回渲染列表 HTML
 *   - file/destroy 删除单个文件并回渲染列表 HTML
 */

use Dou\Core\Web\Routing\Route;
use Dou\Front\Controller\File\FileController;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::post('file/box', FileController::class, 'box', 'file', 'file.box');
Route::post('file/destroy', FileController::class, 'destroy', 'file', 'file.destroy');
