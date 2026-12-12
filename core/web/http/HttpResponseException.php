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

namespace Dou\Core\Web\Http;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 携带 Response 的异常，供 Service 等无法 return 到管道时短路到内核 send。
 */
class HttpResponseException extends \Exception
{
    /** @var Response */
    private $response;

    /**
     * @param Response $response
     * @param string $message
     * @param int $code
     * @param \Exception|null $previous
     */
    public function __construct(Response $response, $message = '', $code = 0, $previous = null)
    {
        // 隐式 nullable 兼容（5.6 无 ?Type、8.4 弃用隐式 nullable）：去 \Exception 提示，体内守护。
        // 7+ 的 \Error 属 \Throwable 但非 \Exception，也放行；非 Throwable 归一为 null。
        if ($previous !== null && !($previous instanceof \Exception) && !($previous instanceof \Throwable)) {
            $previous = null;
        }
        parent::__construct((string) $message, (int) $code, $previous);
        $this->response = $response;
    }

    /**
     * @return Response
     */
    public function getResponse()
    {
        return $this->response;
    }
}
