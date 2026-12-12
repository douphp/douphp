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
use Dou\Core\Web\Template\DouView;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台工作台视图变量注入中间件
 *
 * 向后台布局模板注入 `global_admin` / `workspace` / `unum` 变量。
 * 挂载链上位于 {@see AuthMiddleware} 与 {@see PermissionMiddleware}
 * 之后——确保「登录态已恢复且模块准入已通过」的请求才注入；登录页 / 越权重定向均不会进入本层。
 *
 * 当前管理员上下文从 `auth('admin')->user()` 读取（AuthMiddleware 已完成注入）；
 * 上下文为空（如登录页放行）或视图引擎不可用时静默跳过。
 */
class AdminWorkspaceMiddleware implements MiddlewareInterface
{
    /**
     * @param callable $next
     * @return mixed
     */
    public function handle($next)
    {
        $admin = (array) auth('admin')->user();
        if (empty($admin)) {
            return $next();
        }

        $engine = app(DouView::class);
        if ($engine === null) {
            return $next();
        }

        $engine->assign('global_admin', $admin);
        $engine->assign('token', csrf()->ensure('static_admin'));
        $engine->assign('csrf_token', csrf()->token('static_admin'));

        return $next();
    }
}
