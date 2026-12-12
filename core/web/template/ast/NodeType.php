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

namespace Dou\Core\Web\Template\Ast;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * AST 节点类型常量。{@see Parser} 据 Token 产出这些类型的 {@see Node}，{@see \Dou\Core\Web\Template\CodeGenerator} 据此 emit PHP。
 */
class NodeType
{
    /** @var string 文档根（顶层节点容器） */
    const DOCUMENT = 'document';
    /** @var string 原始文本块（HTML） */
    const TEXT = 'text';
    /** @var string 变量/对象/数字输出（{$x|mod}） */
    const ECHO_ = 'echo';
    /** @var string 变量三元（{$a ? x : y}） */
    const TERNARY = 'ternary';
    /** @var string {url ...} */
    const URL = 'url';
    /** @var string {include ...} */
    const INCLUDE_ = 'include';
    /** @var string {assign ...} */
    const ASSIGN = 'assign';
    /** @var string {if}/{elseif}/{else}/{/if} */
    const IF_ = 'if';
    /** @var string {foreach}/{foreachelse}/{/foreach} */
    const FOREACH_ = 'foreach';
    /** @var string {list}/{listelse}/{/list}（Portal 模块列表数据块） */
    const LIST_ = 'list';
    /** @var string {category}/{categoryelse}/{/category}（Portal 分类树数据块） */
    const CATEGORY = 'category';
    /** @var string {strip}/{/strip} */
    const STRIP = 'strip';
    /** @var string {literal}...{/literal} */
    const LITERAL = 'literal';
    /** @var string {* 注释 *} */
    const COMMENT = 'comment';
    /** @var string {php}...{/php}（编译期拒绝） */
    const PHP = 'php';
    /** @var string {ldelim}/{rdelim} */
    const DELIM = 'delim';
    /** @var string {break} */
    const BREAK_ = 'break';
    /** @var string {continue} */
    const CONTINUE_ = 'continue';
}
