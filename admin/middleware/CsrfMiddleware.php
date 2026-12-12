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

use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Infra\Security\ThrottleStore;
use Dou\Core\Web\Http\ApiResponse;
use Dou\Core\Foundation\Middleware\AbstractCsrfMiddleware;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台 CSRF 校验中间件
 *
 * 后台令牌模型统一：登录成功后下发共享静态令牌 static_admin，各表单页 `csrf()->token()` 渲染、
 * 提交时由本中间件自动校验，无需控制器再写 checkToken。
 *
 * 完全豁免 csrf 的路由（`cloud/install_step` 安装 JSON API）由路由级
 * `->withoutMiddleware(['csrf'])` 声明式豁免，不在本中间件内硬编码名单。
 *
 * 例外令牌：
 * - `login/password_reset_post`（找回密码提交）：匿名流程，使用一次性令牌 password_reset；
 * - `backup/backup`、`backup/import`：分卷备份 / 导入为带 token 的 GET 续跑链接，GET 也校验；
 * - `cloud/snapshot_restore`、`cloud/snapshot_rescue`、`cloud/snapshot_abandon`、
 *   `cloud/snapshot_maintenance_off`：升级还原点的链式续跑 / 生成急救链接 / 放弃还原 /
 *   恢复维护原值，同为带 token 的 GET 链接；
 * - `order/report/export`：报表导出为带 token 的 GET 链接，GET 也校验。
 */
class CsrfMiddleware extends AbstractCsrfMiddleware
{
    /**
     * 登录提交按来源限流，校验失败的提交也计入配额。
     *
     * @param callable $next 下一个中间件
     * @return mixed
     */
    public function handle($next)
    {
        $request = request();
        if ($request->routeModule() === 'login' && $request->routeAction() === 'post') {
            $store = new ThrottleStore(Config::get('security.throttle.store'));
            $key = 'admin-login:' . $request->ip();
            if (!$store->attempt($key, 60, 600)) {
                $response = message()->respond(lang('login_rate_limited'), route('admin.login'), 'out');
                $response->setStatusCode(429);
                $response->setHeader('Retry-After', (string) max(1, $store->availableIn($key)));
                return $response;
            }
        }

        return parent::handle($next);
    }

    /**
     * @param string $module
     * @param string $action
     * @param string $sub
     * @param array $candidates
     * @return string
     */
    protected function tokenIdFor($module, $action, $sub, array $candidates)
    {
        if (in_array('login/password_reset_post', $candidates, true)) {
            return 'password_reset';
        }

        return 'static_admin';
    }

    /**
     * @return array
     */
    protected function getTokenRoutes()
    {
        return array(
            'backup/backup',
            'backup/import',
            'cloud/snapshot_restore',
            'cloud/snapshot_rescue',
            'cloud/snapshot_abandon',
            'cloud/snapshot_maintenance_off',
            'order/report/export',
        );
    }

    /**
     * 后台 CSRF 校验失败：正常会话过期（页面停留过久、重新登录令牌旋转等）占绝大多数，
     * 优先给出可操作指引（刷新页面 / 重新登录），语言包缺 csrf_page_expired 键时回退 illegal。
     * 抛 DomainException，由 admin 入口 catch 后走 message()->respond() 输出
     * 后台 dou_msg.htm 统一提示页（含倒计时、返回按钮、admin 布局），与 front 端 reject 对称。
     *
     * @return void
     */
    protected function reject()
    {
        $message = lang('csrf_page_expired', lang('illegal'));
        if (request()->wantsJson()) {
            ApiResponse::throwError('CSRF_EXPIRED', $message, array(), 419);
        }
        $back = request()->routeModule() === 'login' ? 'admin.login' : 'admin.index';
        throw new DomainException($message, route($back));
    }
}
