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

namespace Dou\Admin\Service\Cloud;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 云端扩展列表安装状态推导（模块 / 插件 / 模板 / 小程序共用）。
 *
 * 云端 `/extend/list` 只在 items[].action.kind 内表达本站安装情况，本类把它收敛为
 * 模板可直接使用的三态标识，供卡片做徽标、边框色、按钮高亮等差异化展示。
 */
class ExtendStateResolver
{
    /**
     * 推导单条扩展在本站的安装状态。
     *
     * 依据云端 action.kind：installed 为已装且最新，update / buy_then_update 为已装待更新；
     * vip_renew / vip_buy 同一 kind 兼用于「续费后更新」与「续费后安装」，据文案是否含「更新」区分。
     *
     * @param array<string, mixed> $item 云端扩展列表单条
     * @return string installed|update|install
     */
    public static function resolve(array $item)
    {
        $kind = isset($item['action']['kind']) ? (string) $item['action']['kind'] : '';
        $label = isset($item['action']['label']) ? (string) $item['action']['label'] : '';

        if ($kind === 'installed') {
            return 'installed';
        }
        if ($kind === 'update' || $kind === 'buy_then_update') {
            return 'update';
        }
        if ($kind === 'vip_renew' || $kind === 'vip_buy') {
            return (strpos($label, '更新') !== false) ? 'update' : 'install';
        }

        return 'install';
    }
}
