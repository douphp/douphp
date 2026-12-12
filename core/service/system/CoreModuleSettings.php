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

namespace Dou\Core\Service\System;

use Dou\Core\Service\BaseService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 核心模块设定（Domain 读模型）。
 *
 * 输入：{@see ModuleSettingReader::read()} 返回的原始数组。
 * 输出：栏目模块 / 单页模块 / 用户中心模块 / 工作台模块 / 订单关联模块 /
 *      扩展字段模块（link_metadata）/ 隐藏菜单 / 隐藏导航等数组字段，外加 `all_module = column_module + single_module`。
 *
 * 不读 DB、不写 Config，纯字段筛选与合并。
 */
class CoreModuleSettings extends BaseService
{
    /**
     * 由 config/module.php 中需要保留的模块键列表。
     *
     * @var array
     */
    private static $moduleKeys = array(
        'column_module',
        'single_module',
        'link_user_center',
        'link_work_center',
        'link_ai',
        'link_order_item',
        'link_metadata',
        'no_show_menu',
        'no_show_nav',
    );

    /**
     */
    public function __construct()
    {
    }

    /**
     * 构造核心模块设定数组。
     *
     * @param array $raw 由 ModuleSettingReader::read() 返回的原始数据
     * @return array 含 column_module / single_module / link_* / no_show_* / all_module
     */
    public function build(array $raw)
    {
        $coreSetting = array();
        foreach (self::$moduleKeys as $key) {
            $values = isset($raw[$key]) ? $raw[$key] : array();
            $coreSetting[$key] = is_array($values) ? array_filter($values) : array();
        }
        $coreSetting['all_module'] = array_merge(
            $coreSetting['column_module'],
            $coreSetting['single_module']
        );

        return $coreSetting;
    }
}
