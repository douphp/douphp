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

namespace Dou\Core\Support;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 命名转换纯工具
 *
 * 与 Arr / Str / Num / Check 同层的无状态静态工具；不依赖 Config / 容器 / 请求上下文。
 * 收编原 RouteResolver / PrettyRouteMatcher 中重复的 studly / baseModule 实现，作为路由
 * 入站解析与出站生成共用的命名转换单一来源。
 */
class Naming
{
    /**
     * snake_case 段 → Studly 类名片段（如 ai_model → AiModel）
     *
     * @param string $name
     * @return string
     */
    public static function studly($name)
    {
        $parts = explode('_', strtolower((string) $name));
        $out = '';
        foreach ($parts as $p) {
            if ($p !== '') {
                $out .= ucfirst($p);
            }
        }
        return $out;
    }

    /**
     * 去掉 _category 后缀得到主模块名（如 article_category → article）
     *
     * @param string $module
     * @return string
     */
    public static function baseModule($module)
    {
        $module = (string) $module;
        return (substr($module, -9) === '_category') ? substr($module, 0, -9) : $module;
    }

    /**
     * 数据库模块名 → URL 展示模块名。
     *
     * DouPHP 历史约定：article 模块对外 URL 段固定为 `news`，其它模块原样。
     *
     * @param string $module 数据库模块名（如 article / product / news_category 的 base）
     * @return string
     */
    public static function urlModule($module)
    {
        return ($module === 'article') ? 'news' : (string) $module;
    }

    /**
     * URL 展示模块名 → 数据库模块名（与 {@see urlModule} 互逆）。
     *
     * @param string $urlName URL 第一段
     * @return string
     */
    public static function dbModule($urlName)
    {
        return ($urlName === 'news') ? 'article' : (string) $urlName;
    }
}
