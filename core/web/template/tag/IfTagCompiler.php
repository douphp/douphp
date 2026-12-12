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
 * {@see \Dou\Core\Web\Template\Ast\NodeType::IF_} 标签编译器：
 * 按 Token 顺序逐分支 emit {if}/{elseif}/{else}，条件 lowering 委托表达式层。
 */
class IfTagCompiler implements TagCompilerInterface
{
    /**
     * @inheritDoc
     */
    public function compile(Node $node, TagCompileContext $ctx)
    {
        foreach ($node->branches as $branch) {
            $ctx->setLine($branch['line']);
            switch ($branch['keyword']) {
                case 'if':
                    $ctx->emit($ctx->expr->compileIfCondition($branch['args'], false));
                    break;
                case 'elseif':
                    $ctx->emit($ctx->expr->compileIfCondition($branch['args'], true));
                    break;
                case 'else':
                    $ctx->emit('<?php else: ?>');
                    break;
            }
            $ctx->emitNodes($branch['children']);
        }
        $ctx->emit('<?php endif; ?>');
    }
}
