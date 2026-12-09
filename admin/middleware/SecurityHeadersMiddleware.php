<?php

/**
 * DouPHP®
 * ------------------------------------------------------------------------------------
 * Copyright (c) 2013-2026 漳州豆壳网络科技有限公司 (DouCo® Co.,Ltd.)
 *
 * 本软件基于 MIT 协议开源发布，完整协议文本见项目根目录 LICENSE 文件。
 * 网站地址：http://www.douphp.com
 * ------------------------------------------------------------------------------------
 * Author: DouCo Co.,Ltd.
 * Release Date: 2026-09-08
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
