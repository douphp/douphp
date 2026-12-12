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
 * area 页面顶部 Tab 组声明（组名 = 文件名）
 *
 * 只匹配地区列表页：分区切换是列表级操作，编辑页的归属由记录自身 lang 决定，
 * 不应出现可切换的其它分区。
 *
 * 项由页面数据 area_tabs 提供（服务端已按“多语言页存在扩展语言”决定是否给值，
 * 为空时 inc/tab_nav.tpl 整体跳过），行字段 name / url / current。
 * 格式语义见 AdminTabResolver docblock 的 source.format = link_list。
 */
if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

return array(
    'match' => array('admin.area'),
    'items' => array(
        array('source' => array('var' => 'area_tabs', 'format' => 'link_list', 'active_var' => 'current')),
    ),
);
