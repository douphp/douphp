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
define('IN_DOUCO', true);
define('IS_INSTALL', true);

require dirname(__FILE__) . '/init/version_meta.php';
require dirname(__FILE__) . '/init/php_version_gate.php';
// 最低 PHP 版本由 install/version.php 单一来源提供（不再硬编码）
douphp_require_min_php();

require dirname(__FILE__) . '/run.php';
