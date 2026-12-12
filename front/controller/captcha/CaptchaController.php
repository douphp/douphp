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

namespace Dou\Front\Controller\Captcha;

use Dou\Core\Facade\Session;
use Dou\Core\Foundation\Api\ApiCodes;
use Dou\Core\Infra\Security\Captcha;
use Dou\Core\Support\Check;
use Dou\Core\Web\Http\ApiResponse;
use Dou\Core\Web\Http\Request;
use Dou\Front\Controller\BaseController;
use Dou\Front\Service\User\PasswordResetService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 验证码控制器
 */
class CaptchaController extends BaseController
{
    /** @var Captcha */
    private $captcha;

    /**
     * @param Captcha $captcha
     */
    public function __construct(Captcha $captcha)
    {
        $this->captcha = $captcha;
    }

    public function index()
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $this->captcha->createCaptcha(80, 30);
    }

    /**
     * 下发验证码（`route=captcha/verification`）。
     *
     * @param Request $request
     * @return void
     */
    public function verification(Request $request)
    {
        $purpose = (string) $request->post('purpose', '');
        $token = (string) $request->post('captcha_token', '');
        if ($purpose === '') {
            foreach (array('register', 'login', 'password_reset', 'account_change', 'change_mobile', 'change_email') as $candidate) {
                if ($this->captcha->tokenCheck($token, '', $candidate) === 'ok') {
                    $purpose = $candidate;
                    break;
                }
            }
        }
        if ($purpose === 'password_reset') {
            $account = (string) Session::get('action_account');
            if ($account === '' || Session::get('verification_purpose') !== $purpose || $this->captcha->tokenCheck($token, '', $purpose) !== 'ok') {
                ApiResponse::throwError(ApiCodes::BUSINESS_RULE_VIOLATION, lang('illegal'), array(), 422);
            }
            $result = (new PasswordResetService())->sendResetCode($account);
            if (!empty($result['verification']) && !empty($result['version'])) {
                $type = Check::email($account) ? 'email' : 'sms';
                $this->captcha->storeCode($purpose, $type, $result['verification']);
                Session::set('password_reset_version', $result['version']);
            }
        } else {
            $check = in_array($purpose, array('login', 'account_change'), true) ? 'allow_phone_exist' : 'no_allow_phone_exist';
            if ($purpose === '') {
                $check = (string) $request->post('check', $check);
            }
            $result = $this->captcha->sendCaptcha(
                (string) $request->post('type', ''),
                (string) $request->post('account', ''),
                $token,
                $check,
                '',
                $purpose
            );
        }
        if (!empty($result['retry_after'])) {
            header('Retry-After: ' . (int) $result['retry_after']);
            ApiResponse::throwError(ApiCodes::RATE_LIMITED, $result['msg'], array(), 429, array('retry_after' => $result['retry_after']));
        }
        // {@see \Dou\Core\Infra\Security\Captcha::sendCaptcha} 契约：返回 array{code:'success'|'fail', msg:string}。
        if (!is_array($result) || !isset($result['code']) || $result['code'] !== 'success') {
            $message = (is_array($result) && !empty($result['msg'])) ? (string) $result['msg'] : (string) lang('illegal');
            ApiResponse::throwError(ApiCodes::BUSINESS_RULE_VIOLATION, $message, array(), 422);
        }
        ApiResponse::throwSuccess(array(), $purpose === 'password_reset' ? lang('user_password_reset_received') : '');
    }
}
