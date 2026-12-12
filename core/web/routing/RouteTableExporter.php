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

namespace Dou\Core\Web\Routing;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 路由表导出器（按端导出 name => pattern 映射）
 *
 * 供小程序命名路由机制使用：后台同步时把 api 端 declared 条目导成 name → pattern 表，
 * 写入各 slug 的 utils/routes.generated.ts，小程序 route(name, params) 据此按名取址。
 *
 * 只取 declared 条目（pattern 已无元变量、可直接填占位符），按端命名空间过滤，
 * 剥去 api 端冗余的 `api.` 前缀（api-only 上下文前缀无歧义）。
 */
class RouteTableExporter
{
    /**
     * 导出指定端的命名路由表。
     *
     * @param string $end 端命名空间，'Api' | 'Front' | 'Admin'（见 RouteEntry::endNamespace）
     * @return array name(剥 api. 前缀) => pattern，按 key 升序
     */
    public static function exportForEnd($end = 'Api')
    {
        $table = array();
        foreach (RouteManifest::getEntries() as $entry) {
            if ($entry->route_type !== 'declared') {
                continue;
            }
            if ($entry->endNamespace() !== $end) {
                continue;
            }
            if ($entry->name === null || $entry->name === '') {
                continue;
            }
            $key = (strpos($entry->name, 'api.') === 0) ? substr($entry->name, 4) : $entry->name;
            $table[$key] = $entry->pattern;
        }
        ksort($table);
        return $table;
    }
}
