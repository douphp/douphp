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

namespace Dou\Front\Model\Concerns;

use Dou\Core\Service\Content\MarkdownRenderer;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 内容列表字段统一 accessor：name 回退 title、description 回退正文摘要。
 *
 * accessor 只做数据语义转换（markdown 渲染 + strip_tags 转纯文本），不截字；
 * 截字长度由调用方按场景自行 Str::excerpt() 收口。
 * 取值统一走 translatedRaw()，保证非默认语言下回退生成的摘要也取自当前语言译文。
 */
trait HasContentListFields
{
    /**
     * 列表名称：name 优先，缺省回退 title（均取当前语言值）。
     *
     * @return string
     */
    public function getNameAttribute()
    {
        if (array_key_exists('name', $this->attributes)) {
            return $this->translatedRaw('name');
        }

        return $this->translatedRaw('title');
    }

    /**
     * 列表摘要：原 description 字段非空即返原值；空时把正文经 Markdown 渲染并 strip_tags 转纯文本全文返回（不截字）。
     *
     * @return string
     */
    public function getDescriptionAttribute()
    {
        $description = $this->translatedRaw('description');
        if ($description) {
            return $description;
        }

        $content = $this->translatedRaw('content');
        $rendered = app(MarkdownRenderer::class)->toHtml($content);

        return trim(strip_tags($rendered));
    }
}
