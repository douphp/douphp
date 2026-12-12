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

namespace Dou\Admin\Controller\Captcha;

use Dou\Admin\Controller\BaseController;
use Dou\Core\Infra\Security\Captcha;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台验证码控制器
 *
 * 与 {@see \Dou\Front\Controller\Captcha\CaptchaController} 各自挂在本端，
 * Session 命名空间分离（admin: `$_SESSION['admin_...']`、front: `$_SESSION['dou_...']`），
 * 后台登录页的验证码必须由本端入口下发，校验侧 {@see Captcha::verify()} 才能在
 * admin 命名空间下读到 HMAC。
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

    /**
     * 下发图形验证码 PNG（`route=captcha`）。
     *
     * @return void
     */
    public function index()
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $this->captcha->createCaptcha(80, 30);
    }
}
