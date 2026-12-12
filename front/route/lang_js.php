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
 * lang_js 语言包 manifest 脚本端点声明式路由
 *
 * 公开 GET：/lang_js（伪静态）或 index.php?route=lang_js。输出 window.__douLang，供
 * theme/default/js/lang.js 在前台各页消费。内容随当前语言包变化，按内容指纹 immutable 缓存。
 */

use Dou\Core\Web\Routing\Route;
use Dou\Front\Controller\Asset\LangController;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

Route::get('lang_js', LangController::class, 'manifest', 'lang_js', 'lang_js');
