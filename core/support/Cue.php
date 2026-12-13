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
 * 后台表单提示（cue）中的调用标签渲染。
 *
 * 语言包只保留句式（%s 占位），标签 HTML 与复制行为统一由本类生成，
 * 避免把类名、data-dou-copy 等交互契约散落到翻译词条里。
 */
class Cue
{
    /**
     * 生成可点击复制的调用标签 HTML。
     *
     * @param string $text 展示与复制的内容（模板调用代码原文）
     * @return string
     */
    public static function copyTag($text)
    {
        return '<em class="copy-tag" data-dou-copy>' . htmlspecialchars((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</em>';
    }
}
