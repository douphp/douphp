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

namespace Dou\Core\Service\Content;

use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\BaseService;
use Dou\Vendor\Parsedown\Parsedown;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * Markdown 渲染读模型：纯文本 → HTML，无任何视图副作用。
 *
 * 行为约定：
 * - 不向输出拼接 `<link href="...content.css">`；正文样式统一由主题 common.css 的
 *   「Content 正文」区块提供（content.css 已合并进 `css/common.css`）。
 * - 按内容本身自动判定格式：HTML 经净化后返回；否则视为 Markdown 转 HTML。
 * - 例外：后台 vditor 编辑表单保留 Markdown 原文，存量 HTML 净化后由 init.js 转 Markdown。
 */
class MarkdownRenderer extends BaseService
{
    /**
     * 将 Markdown 文本渲染为 HTML；HTML 内容经净化后返回。
     *
     * 判定规则：
     * - 后台 vditor 编辑表单：保留 Markdown 源文，净化 HTML 后交前端 html2md 转换；
     *   $force=true 时跳过该例外（知识库索引等非表单场景须统一拿到 HTML）。
     * - 其余场景：命中 HTML 标签即视为 HTML 经净化后返回；
     *   否则视为 Markdown，经 Parsedown 转 HTML。
     *
     * @param string|null $content 原始内容
     * @param bool $force true 时忽略「后台 vditor 回填例外」
     * @return string
     */
    public function toHtml($content = '', $force = false)
    {
        $content = $content ? $content : '';

        // 后台 Vditor 编辑表单：回填 Markdown 源码（存量 HTML 交给 init.js 的 html2md 转换）
        if (!$force && defined('IS_ADMIN') && Config::get('site.editor', '') == 'vditor') {
            return $this->looksLikeHtml($content) ? $this->sanitizeHtml($content) : $content;
        }

        return $this->looksLikeHtml($content)
            ? $this->sanitizeHtml($content)
            : $this->renderMarkdown($content);
    }

    /**
     * 按明确声明的 Markdown 格式安全渲染正文。
     *
     * @param string $content Markdown 源码
     * @return string 正文 HTML
     */
    public function renderMarkdown($content)
    {
        $parsedown = new Parsedown();
        $parsedown->setSafeMode(true);

        return $parsedown->text((string) $content);
    }

    /**
     * 净化富文本正文。
     *
     * @param string $content 富文本正文
     * @return string 净化后的正文
     */
    public function sanitizeHtml($content)
    {
        $xss = xss();

        return $xss !== null ? $xss->content($content) : htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * 保存端格式与过滤决策：按当前编辑器配置处理待入库正文。
     *
     * - vditor：原样保存 Markdown 源码（HTML 过滤会破坏 Markdown 结构）。
     * - ueditor：富文本提交为 HTML，走 XSS 过滤。
     *
     * @param string|null $content 提交的正文
     * @return string
     */
    public function toStore($content)
    {
        $content = $content ? (string) $content : '';

        if (Config::get('site.editor', '') == 'vditor') {
            return $content;
        }

        return $this->sanitizeHtml($content);
    }

    /**
     * 内容是否为 HTML 片段（防止 Markdown 宽泛模式误判 HTML）。
     *
     * 先剔除代码块 / 行内代码再探测，避免 Markdown 正文里的 HTML 示例（如文档中的代码示例）
     * 被误判为 HTML 内容而跳过 Markdown 渲染。
     *
     * @param string $content
     * @return bool
     */
    private function looksLikeHtml($content)
    {
        $probe = preg_replace('/```.*?```|~~~.*?~~~|`[^`]*`/s', '', (string) $content);

        return (bool) preg_match('/<\/?[a-z][a-z0-9]*(?:\s[^>]*)?>/i', $probe);
    }
}
