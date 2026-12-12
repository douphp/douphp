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
 * 功能开关闸（Domain 读模型）。
 *
 * 由 `Config('features')` 数组承担「某模块/功能是否打开」的判定，
 * 同时为后台暴露 `sort` 开关。
 *
 * 与 Session 解耦：是否含 `sort` 由调用方通过 `$includeAdminSort` + `$adminSort` 参数显式传入。
 */
class ModuleFeatureGate extends BaseService
{
    /**
     */
    public function __construct()
    {
    }

    /**
     * 计算 features 数组。
     *
     * @param array $modules 已合并的模块 id 列表（all_module）
     * @param bool $includeAdminSort 是否纳入后台 sort 开关（仅 admin 端为 true）
     * @param bool $adminSort 后台 sort 当前值（来源由调用方决定，如 Session）
     * @return array
     */
    public function resolve(array $modules, $includeAdminSort, $adminSort)
    {
        $features = array();
        foreach ($modules as $coreSettingId) {
            $features[$coreSettingId] = true;
        }

        if ($includeAdminSort) {
            $features['sort'] = (bool) $adminSort;
        }

        return $features;
    }
}
