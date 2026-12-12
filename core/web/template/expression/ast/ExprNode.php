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
 * 表达式 AST 节点（标记联合）。各字段按 {@see ExprNodeType} 取用：
 *
 *   VAR_PATH  : value=变量名；segments=访问段（'.a' / '.$a' / '[..]' / '@prop'）
 *   NUMBER    : value=数字原文
 *   STRING    : value=带引号原文；meta['quote']='"'|'\''
 *   BAREWORD  : value=裸词原文
 *   MATH      : children=操作数节点；meta['ops']=操作符字符序列（children 数 - 1）
 *   MODIFIED  : children[0]=被包裹节点；meta['modifiers']=[ ['name'=>, 'args'=>ExprNode[]] ]
 *   RAW       : value=成品 PHP 片段
 */
class ExprNode
{
    /** @var string 节点类型（{@see ExprNodeType} 常量） */
    public $type;
    /** @var string 标量载荷（变量名 / 数字 / 字符串 / 裸词 / 成品 PHP） */
    public $value = '';
    /** @var string[] 变量访问段序列（仅 VAR_PATH） */
    public $segments = array();
    /** @var ExprNode[] 子节点（MATH 操作数 / MODIFIED 被包裹节点） */
    public $children = array();
    /** @var array 附加载荷（quote / ops / modifiers） */
    public $meta = array();

    /**
     * @param string $type 节点类型
     * @param string $value 标量载荷
     */
    public function __construct($type, $value = '')
    {
        $this->type = $type;
        $this->value = $value;
    }
}
