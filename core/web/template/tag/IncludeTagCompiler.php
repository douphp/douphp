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
 * {@see \Dou\Core\Web\Template\Ast\NodeType::INCLUDE_} 标签编译器：
 * {include file=... 具名传参 assign=...} → $ctx->includeTemplate(...)。
 */
class IncludeTagCompiler implements TagCompilerInterface
{
    /**
     * @inheritDoc
     */
    public function compile(Node $node, TagCompileContext $ctx)
    {
        $attrs = $ctx->expr->parseAttrs($node->data['args']);

        if (empty($attrs['file'])) {
            $ctx->expr->syntaxError("missing 'file' attribute in include tag");
        }

        $includeFile = null;
        $assignVar = null;
        $argList = array();

        foreach ($attrs as $argName => $argValue) {
            if ($argName == 'file') {
                $includeFile = $argValue;
                continue;
            } elseif ($argName == 'assign') {
                $assignVar = $argValue;
                continue;
            }
            $argList[] = "'$argName' => $argValue";
        }

        $varsExpr = 'array(' . implode(', ', $argList) . ')';

        $output = '<?php ';
        if ($assignVar !== null) {
            $output .= "\$ctx->includeTemplate($includeFile, $varsExpr, $assignVar);";
        } else {
            $output .= "\$ctx->includeTemplate($includeFile, $varsExpr);";
        }
        $output .= ' ?>';

        $ctx->emit($output);
    }
}
