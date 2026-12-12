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

use Dou\Core\Foundation\Middleware\MiddlewareInterface;
use Dou\Core\Web\Http\ApiResponse;
use Dou\Core\Web\Http\HttpResponseException;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台认证中间件
 *
 * 鉴权单一职责：经 `auth('admin')->restoreFromSession()` 恢复登录态；未登录抛
 * HttpResponseException 跳登录页，登录态注入完成后放行管道。
 *
 * 免登入口（登录页 / 验证码图片）由路由级 `->withoutMiddleware(['auth', ...])` 声明式豁免，
 * 不在本中间件内硬编码模块名单。
 *
 * 视图层全局变量（global_admin / workspace / unum）由 {@see AdminWorkspaceMiddleware} 承载；
 * 模块准入由 {@see PermissionMiddleware} 承载。
 */
class AuthMiddleware implements MiddlewareInterface
{
    /**
     * @param callable $next
     * @return mixed
     */
    public function handle($next)
    {
        $adminInfo = auth('admin')->restoreFromSession((string) request()->ip());
        if (!$adminInfo) {
            if (request()->wantsJson()) {
                ApiResponse::throwError('UNAUTHORIZED', lang('login_timeout', lang('illegal')), array(), 401,
                    array('jump_url' => route('admin.login')));
            }
            throw new HttpResponseException(redirect(route('admin.login')));
        }

        return $next();
    }
}
