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

namespace Dou\Core\Foundation\Middleware;

use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Web\Http\Request;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 可信代理中间件（三端共用，管道最前置）。
 *
 * 真正的可信代理判定已在 Init 早期 {@see \Dou\Core\Init\InitTrait::loadSecurityConfig()}
 * 生效（因 Request::ip() 在管道之前就被 AuditService / 续登读取）。本中间件只是**幂等**地
 * 再断言一次 `security.trusted_proxies`，保证即便某端 Init 顺序异常也不致漏设，且语义集中可读。
 *
 * 默认 trusted_proxies 为空 = 不信任任何代理，Request::ip() 仅取 REMOTE_ADDR。
 */
class TrustProxyMiddleware implements MiddlewareInterface
{
    /**
     * @param callable $next
     * @return mixed
     */
    public function handle($next)
    {
        $proxies = Config::get('security.trusted_proxies', array());
        Request::setTrustedProxies(is_array($proxies) ? $proxies : array());

        return $next();
    }
}
