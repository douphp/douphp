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

namespace Dou\Admin\Middleware;

use Dou\Core\Foundation\Middleware\AbstractSecurityHeadersMiddleware;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台基线安全响应头中间件，为密码找回页补充缓存与来源策略。
 */
class SecurityHeadersMiddleware extends AbstractSecurityHeadersMiddleware
{
    /**
     * 下发后台安全响应头。
     *
     * @param callable $next 下一个中间件
     * @return mixed
     */
    public function handle($next)
    {
        return parent::handle(function () use ($next) {
            $request = request();
            if (!headers_sent() && $request->routeModule() === 'login'
                && in_array($request->routeAction(), array('password_reset', 'password_reset_post'), true)) {
                header('Cache-Control: no-store');
                header('Referrer-Policy: no-referrer');
            }
            return $next();
        });
    }
}
