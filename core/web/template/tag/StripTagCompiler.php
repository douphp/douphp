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

use Dou\Core\Web\Template\Ast\Node;
use Dou\Core\Web\Template\Contract\TagCompilerInterface;
use Dou\Core\Web\Template\TagCompileContext;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * {@see \Dou\Core\Web\Template\Ast\NodeType::STRIP} 标签编译器：以哨兵 '{strip}' /
 * '{/strip}' 标记块边界，空白折叠由 {@see \Dou\Core\Web\Template\CodeGenerator::assemble()}
 * 统一处理；块内标签后不追加换行（$ctx->additionalNewline 置空）。
 */
class StripTagCompiler implements TagCompilerInterface
{
    /**
     * @inheritDoc
     */
    public function compile(Node $node, TagCompileContext $ctx)
    {
        if ($ctx->stripDepth++ == 0) {
            $ctx->additionalNewline = '';
            $ctx->emit('{strip}');
        } else {
            $ctx->emit('');
        }

        $ctx->emitNodes($node->children);

        if (--$ctx->stripDepth == 0) {
            $ctx->additionalNewline = "\n";
            $ctx->emit('{/strip}');
        } else {
            $ctx->emit('');
        }
    }
}
