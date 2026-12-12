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
 *
 * DouPHP — install 物料版本元信息读取器（须为 PHP 5.2 可解析语法）
 */
if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 读取 install 物料根元信息（install/version.php）。
 *
 * 该文件仅承载最低 PHP / MySQL 要求；安装版本串不在其中——唯一来源是
 * install/data/backup/douphp.sql 的 dou_config.douphp_version（安装流程直接解析该 SQL）。
 *
 * 本文件先于 install/run.php 的自动加载器注册被加载，故用全局函数 + 直接 include 实现，
 * 不依赖任何命名空间类；语法保持 PHP 5.2 可解析（PHP 过低时仍能正常解析并输出门禁提示）。
 *
 * @return array array('php_min' => string, 'mysql_min' => string)
 */
if (!function_exists('douphp_install_version_meta')) {
    function douphp_install_version_meta()
    {
        static $meta = null;
        if ($meta !== null) {
            return $meta;
        }

        $file = dirname(dirname(__FILE__)) . '/version.php';
        $meta = is_file($file) ? include $file : array();
        if (!is_array($meta)) {
            $meta = array();
        }

        return $meta;
    }
}

/**
 * install 最低 PHP 版本（version.php 的 php_min；缺失时兜底 5.6.0）。
 *
 * @return string
 */
if (!function_exists('douphp_install_min_php')) {
    function douphp_install_min_php()
    {
        $meta = douphp_install_version_meta();

        return (isset($meta['php_min']) && (string) $meta['php_min'] !== '') ? (string) $meta['php_min'] : '5.6.0';
    }
}

/**
 * install 最低 MySQL 版本（version.php 的 mysql_min；缺失时兜底 5.5.3）。
 *
 * @return string
 */
if (!function_exists('douphp_install_min_mysql')) {
    function douphp_install_min_mysql()
    {
        $meta = douphp_install_version_meta();

        return (isset($meta['mysql_min']) && (string) $meta['mysql_min'] !== '') ? (string) $meta['mysql_min'] : '5.5.3';
    }
}
