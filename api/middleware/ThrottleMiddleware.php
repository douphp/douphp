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

namespace Dou\Api\Middleware;

use Dou\Core\Foundation\Api\ApiCodes;
use Dou\Core\Foundation\Middleware\AbstractThrottleMiddleware;
use Dou\Core\Web\Http\ApiResponse;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * API 端定向限流中间件。
 *
 * 对登录 / 注册 / 手机号登录 / 找回密码 / 短信验证码下发，以及公共匿名写接口（留言 / 咨询 /
 * 邮件订阅）与防伪查询按 IP 限流；超限返回 JSON 429。
 */
class ThrottleMiddleware extends AbstractThrottleMiddleware
{
    /**
     * 路由键 → 配额（max 次 / window 秒）。
     *
     * @var array
     */
    private static $limits = array(
        'user/login_post' => array('max' => 5, 'window' => 60),
        'user/login_phone_post' => array('max' => 5, 'window' => 60),
        'user/register_post' => array('max' => 5, 'window' => 60),
        'user/password_reset_post' => array('max' => 5, 'window' => 300),
        'captcha/verification' => array('max' => 5, 'window' => 300),
        'form/captcha' => array('max' => 30, 'window' => 60),

        // 公共匿名写接口：与各 controller 业务层 isWaterByIp 互补，前置按 IP 拦高频。
        'guestbook/store' => array('max' => 5, 'window' => 300),
        'consultation/store' => array('max' => 5, 'window' => 300),
        'email/store' => array('max' => 5, 'window' => 300),

        // 评论发表与评论图片上传：会员身份写接口同样按 IP 收敛，防批量灌水与存储滥用
        'comment/user/store' => array('max' => 10, 'window' => 60),
        'comment/user/filebox' => array('max' => 20, 'window' => 60),

        // 防伪码查询放宽（扫多个 SN 的合法场景），但收敛批量枚举。
        'sn/search' => array('max' => 20, 'window' => 60),

        // LLM 成本端点：防滥用刷量。
        'chat/stream' => array('max' => 20, 'window' => 60),
        'chat/new_session' => array('max' => 10, 'window' => 60),

        // 余额核销 / 付款码 / 提现申请：防止高频扣款与枚举
        'money/work/use' => array('max' => 30, 'window' => 60),
        'money/work/search' => array('max' => 60, 'window' => 60),
        'money/user/pay_code' => array('max' => 30, 'window' => 60),
        'withdraw/user/apply_post' => array('max' => 5, 'window' => 300),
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
     * 超限：返回 JSON 429 后终止。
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
        ApiResponse::error(ApiCodes::RATE_LIMITED, $msg, array(), 429, array('retry_after' => $retryAfter))->send();
        exit;
    }
}
