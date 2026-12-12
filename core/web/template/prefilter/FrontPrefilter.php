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

namespace Dou\Core\Web\Template\Prefilter;

use Dou\Core\Web\Template\Contract\PrefilterContext;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台模板预过滤（静态方法供 DouView::registerPrefilter 注册）
 *
 * 奇异行为锁定：运行期 theme_path 在编译期被字面烘焙进编译源，故 front 编译产物含绝对主题路径、
 * 编译缓存与主题强绑定；切主题 / 升级引擎须清缓存（靠 COMPILE_REVISION 自动失效）。
 */
class FrontPrefilter
{
    /**
     * 前台：主题静态资源改为绝对路径；还原注释中的标签
     *
     * @param string $source 模板源码
     * @param PrefilterContext $engine 编译前上下文（仅读 assign）
     * @return string
     */
    public static function apply($source, PrefilterContext $engine)
    {
        $theme_path = '';
        $site = $engine->getAssigned('site');
        $assignedThemePath = $engine->getAssigned('theme_path');
        if (isset($GLOBALS['_THEME_PATH']) && $GLOBALS['_THEME_PATH'] !== '') {
            $theme_path = rtrim($GLOBALS['_THEME_PATH'], '/');
        } elseif ($assignedThemePath !== null && $assignedThemePath !== '') {
            $theme_path = rtrim($assignedThemePath, '/');
        } elseif (!empty($site['site_theme']) && defined('ROOT_URL')) {
            $theme_path = rtrim(ROOT_URL . 'theme/' . $site['site_theme'] . '/', '/');
        }

        if ($theme_path !== '') {
            $source = preg_replace('/\"(..\/)*images\//Ums', "\"$theme_path/images/", $source);
            $source = preg_replace('/\(images\//Ums', "($theme_path/images/", $source);
            $source = preg_replace('/href\=\"(..\/)*(css\/){0,1}([A-Za-z0-9\/._-]+)\.css/Ums', "href=\"$theme_path/$2$3.css", $source);
            $source = preg_replace('/src=\"(..\/)*js\/([A-Za-z0-9\/._-]+)\.js/Ums', "src=\"$theme_path/js/$2.js", $source);
        }

        $source = preg_replace('/^<meta\shttp-equiv=["|\']Content-Type["|\']\scontent=["|\']text\/html;\scharset=(?:.*?)["|\'][^>]*?>\r?\n?/i', '', $source);
        // 还原注释中的模板标签：注释体内含完整 {..} 标签时去掉 <!-- --> 包裹并激活其中全部标签
        // （如 {foreach}...{/foreach} 并存时须整体激活，只保留首个标签会丢闭合配对报 mismatched tag）；
        // 文本仅保留在成对块内部（如 <!-- {if !$first}、{/if} --> 的「、」），
        // 成对结构之外的说明文字（如 <!-- {if $rec eq 'default'} 起始页 --> 的「起始页」）丢弃，
        // 与旧 remove_html_comments 过滤器口径一致。
        // 含「不像标签」的花括号片段时（如文档块的 {prefix}），restoreCommentTags 返回 null 保留原注释，
        // 由 Lexer 的 HTML 注释保护区整段吞掉，不参与标签解析。
        $source = preg_replace_callback('/<!--(.*?)-->/', function ($m) {
            $restored = self::restoreCommentTags($m[1]);

            return $restored === null ? $m[0] : $restored;
        }, $source);

        return $source;
    }

    /**
     * 还原单条注释体内的模板标签（与 AdminPrefilter::restoreCommentTags() 逐字一致，改动须同步）。
     *
     * @param string $body 注释体（<!-- 与 --> 之间的内容，不跨行）
     * @return string|null 无完整 {..} 标签、或存在不像标签的花括号片段时返回 null（调用方保留原注释）
     */
    private static function restoreCommentTags($body)
    {
        if (!preg_match_all('/\{[^{}]*\}/', $body, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        // 剥壳守卫：注释体内的花括号片段须全部「像标签」，否则整条注释视为文档说明、保留原注释，
        // 交由 Lexer 的 HTML 注释保护区整段吞掉（避免 {prefix} 这类参数占位写法被当标签报 syntax error）。
        foreach ($matches[0] as $match) {
            if (!self::looksLikeTag($match[0])) {
                return null;
            }
        }

        // 块标签全集：Parser 入栈容器（if/foreach/list/category/strip）+ Lexer 保护区（literal）
        static $openKeywords = array('if', 'foreach', 'list', 'category', 'strip', 'literal');

        $tags = array();
        $stack = array();
        $ranges = array(); // 成对块内部区间 [开标签结束, 闭标签开始)

        foreach ($matches[0] as $match) {
            $tag = $match[0];
            $start = $match[1];
            $end = $start + strlen($tag);
            $tags[] = array($start, $end);

            $command = strtolower(preg_replace('/\s.*$/', '', trim(substr($tag, 1, -1))));
            if (in_array($command, $openKeywords, true)) {
                $stack[] = array($command, $end);
            } elseif (substr($command, 0, 1) === '/' && in_array(substr($command, 1), $openKeywords, true)) {
                if ($stack && $stack[count($stack) - 1][0] === substr($command, 1)) {
                    $pair = array_pop($stack);
                    $ranges[] = array($pair[1], $start);
                }
            }
        }

        $result = '';
        $cursor = 0;
        foreach ($tags as $position) {
            if (self::insideCommentRange($cursor, $position[0], $ranges)) {
                $result .= substr($body, $cursor, $position[0] - $cursor);
            }
            $result .= substr($body, $position[0], $position[1] - $position[0]);
            $cursor = $position[1];
        }
        if (self::insideCommentRange($cursor, strlen($body), $ranges)) {
            $result .= substr($body, $cursor);
        }

        return $result;
    }

    /**
     * 花括号片段是否像合法模板标签（restoreCommentTags 剥壳守卫，与 AdminPrefilter 同名方法逐字一致）。
     *
     * @param string $tag 形如 {if $a} / {$a.b|default:''} / {/if}
     * @return bool
     */
    private static function looksLikeTag($tag)
    {
        $inner = trim(substr($tag, 1, -1));
        if ($inner === '') {
            return false;
        }

        // 变量 / 表达式形态：{$a}、{$a.b|default:''}、{"..."}、{0}
        if (in_array(substr($inner, 0, 1), array('$', '"', "'"), true) || is_numeric($inner)) {
            return true;
        }

        // 命令形态：Parser 命令全集 + 循环块三态 + Lexer 保护区关键字
        static $known = array(
            'if', 'elseif', 'else', '/if',
            'foreach', 'foreachelse', '/foreach',
            'list', 'listelse', '/list',
            'category', 'categoryelse', '/category',
            'strip', '/strip',
            'literal', '/literal',
            'php', '/php',
            'break', 'continue',
            'ldelim', 'rdelim',
            'include', 'assign', 'url',
        );

        return in_array(strtolower(preg_replace('/\s.*$/', '', $inner)), $known, true);
    }

    /**
     * 判断 [start, end) 是否完全落在任一成对块区间内。
     *
     * @param int $start 区间起偏移
     * @param int $end 区间止偏移
     * @param array $ranges 成对块区间列表
     * @return bool
     */
    private static function insideCommentRange($start, $end, array $ranges)
    {
        foreach ($ranges as $range) {
            if ($start >= $range[0] && $end <= $range[1]) {
                return true;
            }
        }

        return false;
    }
}
