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

namespace Dou\Front\Middleware;

use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Foundation\Middleware\AbstractThrottleMiddleware;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台定向限流中间件。
 *
 * 仅对敏感端点按 IP 限流（与登录失败限流 LoginService::ipRateLimited 独立、互补）：
 * 登录 / 注册 / 手机号登录 / 找回密码 / 短信验证码下发 / 公共表单提交 / 评论发表。其余路由不限流。
 */
class ThrottleMiddleware extends AbstractThrottleMiddleware
{
    /**
     * 路由键 → 配额（max 次 / window 秒）。
     *
     * @var array
     */
    private static $limits = array(
        'captcha' => array('max' => 30, 'window' => 60),
        'user/login_post' => array('max' => 5, 'window' => 60),
        'user/login_phone_post' => array('max' => 5, 'window' => 60),
        'user/register_post' => array('max' => 5, 'window' => 60),
        'user/password_reset_post' => array('max' => 5, 'window' => 300),
        'captcha/verification' => array('max' => 5, 'window' => 300),
        'user/verify/verification_post' => array('max' => 10, 'window' => 300),
        'user/verify/mobile_post' => array('max' => 10, 'window' => 300),
        'user/verify/email_post' => array('max' => 10, 'window' => 300),
        'guestbook/store' => array('max' => 10, 'window' => 60),
        'landing/submit' => array('max' => 10, 'window' => 60),
        'consultation/store' => array('max' => 10, 'window' => 60),
        // 评论发表：会员身份提交也按 IP 收敛，防被盗号或批量灌水刷评
        'comment/user/store' => array('max' => 10, 'window' => 60),
        'distribution/apply_post' => array('max' => 10, 'window' => 300),
        'chat/stream' => array('max' => 20, 'window' => 60),
        'chat/new_session' => array('max' => 10, 'window' => 60),

        // 余额消费与提现：防止高频核销/申请
        'money/user/use' => array('max' => 30, 'window' => 60),
        'withdraw/user/store' => array('max' => 5, 'window' => 300),
    );

    /**
     * @param string $module
     * @param string $action
     * @param string $sub
     * @return array|null
     */
    protected function throttleFor($module, $action, $sub)
    {
        foreach ($this->candidates($module, $action, $sub) as $candidate) {
            if (isset(self::$limits[$candidate])) {
                return self::$limits[$candidate];
            }
        }

        return null;
    }

    /**
     * 超限：提示后跳首页（前台错误 UX，与 DomainException 渲染一致）。
     *
     * @param int $retryAfter
     * @return void
     */
    protected function reject($retryAfter)
    {
        if (!headers_sent()) {
            header('Retry-After: ' . (int) $retryAfter);
        }
        $msg = sprintf(lang('verification_retry_after'), max(1, $retryAfter));
        if (request()->wantsJson() || request()->isAjax()) {
            \Dou\Core\Web\Http\ApiResponse::throwError(\Dou\Core\Foundation\Api\ApiCodes::RATE_LIMITED, $msg, array(), 429, array('retry_after' => $retryAfter));
        }

        throw new DomainException($msg, HOME_URL);
    }
}
