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

namespace Dou\Core\Foundation\Event;

use Dou\Admin\Service\Mail\SiteMail as AdminSiteMail;
use Dou\Front\Service\Mail\SiteMail as FrontSiteMail;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 可选邮件通知：通过站点参数开关启用，默认不产生任何额外邮件。
 *
 * 仅负责将系统事件桥接到 `Dou\Front\Service\Mail\SiteMail` 与
 * `Dou\Admin\Service\Mail\SiteMail` 上的静态处理方法；具体收件人、正文与
 * 开关逻辑由 SiteMail 内部维护。
 *
 * 需在 bootstrap 中调用一次 {@see register()}。
 */
class MailNotificationRegistrar
{
    /** @var bool */
    private static $registered = false;

    /**
     * 注册监听（幂等，多次调用无效）。
     *
     * @return void
     */
    public static function register()
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        Event::listen(SystemEvents::ORDER_PAID, array(FrontSiteMail::class, 'onOrderPaid'), 0);
        Event::listen(SystemEvents::ADMIN_LOGIN_SUCCESS, array(AdminSiteMail::class, 'onAdminLoginSuccess'), 0);
        Event::listen(SystemEvents::AFTERSALE_HANDLED, array(AdminSiteMail::class, 'onAftersaleHandled'), 0);
        Event::listen(SystemEvents::ORDER_PAYMENT_SITE_MAIL_SENT, array(FrontSiteMail::class, 'onOrderPaymentSiteMailSent'), 0);
    }
}
