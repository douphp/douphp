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

namespace Dou\Core\Web\Template\Expression\Ast;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 表达式 AST 节点类型。{@see \Dou\Core\Web\Template\Expression\ExprParser} 产出，
 * {@see \Dou\Core\Web\Template\Expression\ExprEmitter} 据此 emit $ctx PHP。
 */
class ExprNodeType
{
    /** @var string 变量访问路径（$name.a.b[0][$k]，含 $smarty.* 与 @foreach 属性） */
    const VAR_PATH = 'var_path';
    /** @var string 数字字面量 */
    const NUMBER = 'number';
    /** @var string 字符串字面量（含引号，双引号需展开内嵌变量） */
    const STRING = 'string';
    /** @var string 裸词（true/false/null 等保留词或需转字面量的标识符） */
    const BAREWORD = 'bareword';
    /** @var string 算术链（operands 以 ops 连接） */
    const MATH = 'math';
    /** @var string 修饰器包裹（target 外套 |name:args） */
    const MODIFIED = 'modified';
    /** @var string 预解析片段（$smarty.* 由 BuiltinVarResolver 产出的成品 PHP） */
    const RAW = 'raw';
}
