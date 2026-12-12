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
if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * install 路由映射表：模块 => 控制器类名（FQCN）
 *
 * URL 格式：install/index.php?route=module/action
 * - 空 route 默认走 IndexController::index
 * - 安装锁存在时强制走 LockController::index（由 Router 控制）
 */
return array(
    'index' => 'Dou\\Install\\Controller\\IndexController',
    'check' => 'Dou\\Install\\Controller\\CheckController',
    'setting' => 'Dou\\Install\\Controller\\SettingController',
    'install' => 'Dou\\Install\\Controller\\InstallController',
    'finish' => 'Dou\\Install\\Controller\\FinishController',
    'lock' => 'Dou\\Install\\Controller\\LockController',
);
