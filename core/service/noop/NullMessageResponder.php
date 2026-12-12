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

namespace Dou\Core\Service\Noop;

use Dou\Core\Contract\MessageResponderInterface;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * API 端兜底的「提示页 + 跳转」实现：API 不渲染 HTML 提示页，统一抛错避免被误用。
 *
 * API 业务里几乎不会触达 message()；唯一可能的边界是核心服务跨端复用时调用 message()->respond()
 * 在 API 端不应当发生。Null 实现以异常抛出让问题在最早期暴露。
 */
class NullMessageResponder implements MessageResponderInterface
{
    /**
     * {@inheritDoc}
     */
    public function respond($text = '', $url = '', $out = '', $time = 3, $check = '', $btnValue = '', $checkMethod = '')
    {
        throw new \RuntimeException(
            'message()->respond() is not available in API shell. '
            . 'Replace it with ApiResponse::success/error or a structured payload.'
        );
    }
}
