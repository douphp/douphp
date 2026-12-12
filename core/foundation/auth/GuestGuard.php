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

namespace Dou\Core\Foundation\Auth;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 游客 Guard：会员模块未安装 / 未启用时由 front / api Init 兜底注册到 {@see AuthManager}。
 *
 * 为可选能力缺席时提供签名完整、行为无害的占位 Guard，避免 user 模块未装时
 * `auth('front')->id()` / `auth('api')->check()` 等调用抛 RuntimeException。
 *
 * 返回值严格按 {@see GuardContract} docblock 的「未登录约定」：
 * - id()    → 0
 * - user()  → array()
 * - check() → false
 * - guest() → true
 *
 * 故意 **不** 实现 {@see StatefulGuardContract}：登录 / 登出语义需要真实 user 模块；
 * 若调用面在 user 模块缺席时仍尝试 attempt/login/logout，更适合让上层路由 / 控制器
 * 在入口提示「请先安装会员模块」，而不是在 guard 内部静默吃掉。
 */
class GuestGuard implements GuardContract
{
    /**
     * {@inheritDoc}
     */
    public function id()
    {
        return 0;
    }

    /**
     * {@inheritDoc}
     */
    public function user()
    {
        return array();
    }

    /**
     * {@inheritDoc}
     */
    public function check()
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    public function guest()
    {
        return true;
    }
}
