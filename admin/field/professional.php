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
 * professional 模块字段声明（文件名 = 模块名）
 *
 * 随模块安装 / 卸载生命周期（installed 清单 file_list 维护本文件），
 * 由 {@see \Dou\Admin\Service\Field\FieldRegistry::fields()} 装配。
 * 键为 module（可含模块内子资源），值为 字段 => 能力声明：
 *   - lang: text / textarea / editor / image / slots，false 表示不翻译
 *   - ai:   text / content / image，false 表示不参与 AI 生成
 */
if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

return array(
    'professional' => array(
        'title' => array('lang' => 'text', 'ai' => 'text'),
        'content' => array('lang' => 'editor', 'ai' => 'content'),
        'keywords' => array('lang' => 'text', 'ai' => 'text'),
        'description' => array('lang' => 'textarea', 'ai' => 'text'),
        'image' => array('lang' => 'image', 'ai' => 'image'),
    ),
    'professional_category' => array(
        'name' => array('lang' => 'text', 'ai' => 'text'),
        'keywords' => array('lang' => 'text', 'ai' => 'text'),
        'description' => array('lang' => 'textarea', 'ai' => 'text'),
    ),
);
