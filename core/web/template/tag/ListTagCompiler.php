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

namespace Dou\Core\Web\Template\Tag;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * {@see \Dou\Core\Web\Template\Ast\NodeType::LIST_} 标签编译器：
 * {list module=... limit=... sort=... item=... key=... name=... offset=...} + {listelse}。
 *
 * 数据源为 {@see \Dou\Core\Facade\Portal::listFor()}：按 module.column_module /
 * module.single_module（须 moduleSchema listable）白名单分流 columnList / singleList，
 * 卸载模块 / features 关闭时返回空数组走 {listelse} 分支。
 * 循环层：item / key / name / offset（offset 取数后 array_slice）；
 * Portal props：cat（仅栏目型）/ limit（SQL LIMIT）/ sort / excerpt。
 */
class ListTagCompiler extends AbstractPortalLoopTagCompiler
{
    /**
     * @inheritDoc
     */
    protected function tagName()
    {
        return 'list';
    }

    /**
     * @inheritDoc
     */
    protected function portalMethod()
    {
        return 'listFor';
    }
}
