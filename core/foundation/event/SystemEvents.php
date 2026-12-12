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

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 系统级事件名常量。
 */
class SystemEvents
{
    /** 整张订单首次付款完成，事务已提交；每次商品履约不重复触发。 */
    const ORDER_PAID = 'order.paid';

    /** 后台账号密码登录成功（会话已写入） */
    const ADMIN_LOGIN_SUCCESS = 'admin.login.success';

    /** 后台将售后服务单处理完成（状态已改为已处理） */
    const AFTERSALE_HANDLED = 'aftersale.handled';

    /**
     * 订单支付后「站点订单通知邮箱」已成功发送
     * （由 {@see \Dou\Front\Service\Mail\SiteMail::sendOrderPaymentToSite()} 在 `Mail::sendMail` 成功后触发）。
     * 用于额外抄送等扩展，不改变原收件人 logic。
     */
    const ORDER_PAYMENT_SITE_MAIL_SENT = 'order.payment.site_mail_sent';
}
