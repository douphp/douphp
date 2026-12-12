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

use Dou\Core\Web\Template\TagCompileContext;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * {@see \Dou\Core\Web\Template\Ast\NodeType::CATEGORY} 标签编译器：
 * {category module=... item=... key=... name=... offset=...}（纯分类树）/
 * {category module=... with="items" each=... item=...}（分类树 + 每类内容，list = 该分类及全部子孙分类内容，id DESC 截 each 条）
 * + {categoryelse}。
 *
 * 数据源为 {@see \Dou\Core\Facade\Portal::categoryFor()}：仅栏目型模块（module.column_module），
 * with="items" 走 categoryTreeWithItems，否则 categoryTree。with 仅接受字面量 "items"。
 * 循环层：item / key / name / offset；Portal props：each / children / cur / excerpt。
 */
class CategoryTagCompiler extends AbstractPortalLoopTagCompiler
{
    /**
     * @inheritDoc
     */
    protected function tagName()
    {
        return 'category';
    }

    /**
     * @inheritDoc
     */
    protected function portalMethod()
    {
        return 'categoryFor';
    }

    /**
     * @inheritDoc
     */
    protected function extraReservedAttrs()
    {
        return array('with' => true);
    }

    /**
     * with 仅接受字面量 "items"，编译期固化进 props。
     *
     * @inheritDoc
     */
    protected function buildExtraProps(array $attrs, TagCompileContext $ctx)
    {
        if (!isset($attrs['with'])) {
            return array();
        }
        $with = $ctx->expr->dequote($attrs['with']);
        if ($with !== 'items') {
            $ctx->expr->syntaxError("category: 'with' only accepts literal \"items\"");
        }

        return array("'with' => 'items'");
    }
}
