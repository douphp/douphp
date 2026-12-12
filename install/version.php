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
 * 环境最低要求（本文件不再承载版本串）。
 *
 * 安装版本唯一来源：install/data/backup/douphp.sql 的 dou_config.douphp_version
 * （导库后即为站点真实版本，安装流程不再用本文件覆盖）。
 *
 * - php_min   ：最低 PHP 版本（安装入口门禁 / 升级包解压后二次校验，低于即中止）
 * - mysql_min ：最低 MySQL 版本（utf8mb4 字符集自 5.5.3 起支持，为全站编码底座；
 *               与 devtools/mysql-compat-check 判定口径一致）
 *
 * 注意：_update/version.php 与 upgrade/version.php 仍保留 version 字段（升级包的目标版本，
 * 升级引擎据此写 dou_config.douphp_version），两份逐字节一致；本文件不再与之对拷。
 */
return array(
    'php_min' => '5.6.0',
    'mysql_min' => '5.5.3',
);
