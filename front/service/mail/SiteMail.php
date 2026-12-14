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

namespace Dou\Front\Service\Mail;

use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Event\Event;
use Dou\Core\Foundation\Event\SystemEvents;
use Dou\Core\Infra\Database\Connection;
use Dou\Core\Infra\Log\Log;
use Dou\Core\Service\System\ModuleLanguageManifest;
use Dou\Core\Support\Util;
use Dou\Vendor\Mail\Mail;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台站点邮件集中发送服务。
 *
 * 除 `Captcha` 验证码邮件外，前台所有 `Mail::sendMail` 调用均经此入口，
 * 便于日后统一接入日志/队列等基础设施。
 */
class SiteMail
{
    /**
     * 首次整单付款事件：发送失败只记日志，不影响已提交的付款状态。
     *
     * @param array $payload 付款事件载荷（需含 order_sn）
     * @return void
     */
    public static function onOrderPaid($payload)
    {
        if (!is_array($payload) || empty($payload['order_sn']) || !Config::get('site.email', '')) {
            return;
        }
        $orderSn = (string) $payload['order_sn'];
        try {
            if (!self::sendOrderPaymentToSite(DB::getFacadeRoot(), lang_all(), $orderSn)) {
                Log::error('order payment mail failed', array('channel' => 'mail', 'order_sn' => $orderSn));
            }
        } catch (\Exception $e) {
            Log::error('order payment mail failed: ' . $e->getMessage(), array('channel' => 'mail', 'order_sn' => $orderSn));
        } catch (\Throwable $e) {
            Log::error('order payment mail failed: ' . $e->getMessage(), array('channel' => 'mail', 'order_sn' => $orderSn));
        }
    }

    /**
     * 发送「站点订单通知」邮件给 `site.email`，并在成功后触发
     * `SystemEvents::ORDER_PAYMENT_SITE_MAIL_SENT` 供扩展监听。
     *
     * @param Connection $db 数据库连接（用于查询订单行）。
     * @param array $lang 当前请求语言包（缺订单文案键时自动回退站点默认语言包）。
     * @param mixed $orderSn 订单号。
     * @return bool 是否成功送达 SMTP/mail。
     */
    public static function sendOrderPaymentToSite(Connection $db, array $lang, $orderSn)
    {
        $orderSn = (string) $orderSn;
        if ($orderSn === '') {
            return false;
        }

        $siteEmail = Config::get('site.email', '');
        if ($siteEmail === '') {
            return false;
        }

        $order = $db->table('order')->where('order_sn', $orderSn)->find();
        if (!is_array($order) || empty($order)) {
            return false;
        }

        $lang = self::orderMailLang($lang);

        // 收货联系人字段已迁出 dou_order，统一从 dou_order_address 快照补齐
        $addrRow = $db->table('order_address')->where('order_id', (int) $order['id'])->find();
        $order['contact'] = is_array($addrRow) && isset($addrRow['contact_name']) ? $addrRow['contact_name'] : '';
        $order['phone'] = is_array($addrRow) && isset($addrRow['phone']) ? $addrRow['phone'] : '';
        $order['address'] = is_array($addrRow) && isset($addrRow['address']) ? $addrRow['address'] : '';

        $orderCreatedTs = Util::toTimestamp(isset($order['created_at']) ? $order['created_at'] : null);
        $order['created_at'] = $orderCreatedTs !== null ? date('Y-m-d H:i:s', $orderCreatedTs) : '';

        $statusKey = 'order_status_' . (isset($order['status']) ? $order['status'] : '');
        $statusText = isset($lang[$statusKey])
            ? $lang[$statusKey]
            : (isset($order['status']) ? $order['status'] : '');

        $title = (isset($lang['order_success']) ? $lang['order_success'] : '') . '：' . $order['order_sn'];

        $body = (isset($lang['order_created_at']) ? $lang['order_created_at'] : '') . '：' . $order['created_at'] . '<br/>';
        $body .= (isset($lang['order_sn']) ? $lang['order_sn'] : '') . '：' . $order['order_sn'] . '<br/>';
        $orderAmountFormat = Util::formatCurrency(currency()->orderAmount($order), currency()->contextForOrder($order));
        $body .= (isset($lang['order_order_amount']) ? $lang['order_order_amount'] : '') . '：' . $orderAmountFormat . '<br/>';
        $body .= (isset($lang['order_status']) ? $lang['order_status'] : '') . '：' . $statusText . '<br/>';
        // 联系信息无值时整行略过，避免出现「联系人：」这类空标签
        $contactRows = array(
            'order_contact' => isset($order['contact']) ? trim((string) $order['contact']) : '',
            'order_phone' => isset($order['phone']) ? trim((string) $order['phone']) : '',
            'order_address' => isset($order['address']) ? trim((string) $order['address']) : '',
        );
        foreach ($contactRows as $langKey => $value) {
            if ($value !== '') {
                $body .= (isset($lang[$langKey]) ? $lang[$langKey] : '') . '：' . $value . '<br/>';
            }
        }

        $altBody = isset($lang['mail_altbody']) ? $lang['mail_altbody'] : '';

        $sent = self::deliver($siteEmail, $title, $body, $altBody);
        if ($sent) {
            try {
                Event::fire(SystemEvents::ORDER_PAYMENT_SITE_MAIL_SENT, array('order' => $order));
            } catch (\Exception $e) {
                Log::error('order payment mail extension failed: ' . $e->getMessage(), array('channel' => 'mail', 'order_sn' => $orderSn));
            } catch (\Throwable $e) {
                Log::error('order payment mail extension failed: ' . $e->getMessage(), array('channel' => 'mail', 'order_sn' => $orderSn));
            }
        }

        return (bool) $sent;
    }

    /**
     * 在线客服「待接入提醒」邮件，发送到 `param.chat_email`。
     *
     * `send_email_time` 的更新由调用方 `ChatService` 自行处理，本方法仅负责发信。
     *
     * @param Connection $db 数据库连接（保留以与其他方法签名一致，本方法内部不使用）。
     * @param array $lang 当前语言包。
     * @param mixed $serviceId 客服会话 ID。
     * @param string $chatUrl 客服会话 URL。
     * @return bool 是否成功送达。
     */
    public static function sendChatStaffNotification(Connection $db, array $lang, $serviceId, $chatUrl)
    {
        unset($db);

        $to = Config::get('param.chat_email');
        if (empty($to)) {
            return false;
        }

        $subject = isset($lang['chat_email_title']) ? $lang['chat_email_title'] : '';

        $body = (isset($lang['chat_email_custom_number']) ? $lang['chat_email_custom_number'] : '') . $serviceId . '<br>';
        $body .= (isset($lang['chat_email_body']) ? $lang['chat_email_body'] : '') . '<br>';
        $body .= '<a href="' . $chatUrl . '">' . $chatUrl . '</a>';

        $altBody = isset($lang['mail_altbody']) ? $lang['mail_altbody'] : '';

        return (bool) self::deliver($to, $subject, $body, $altBody);
    }

    /**
     * 前台会员忘记密码：发送找回密码邮件。
     *
     * @param string $email 收件人地址（即用户填写的邮箱）。
     * @param array $lang 当前语言包。
     * @param array $user 用户行（至少包含 `email`，用于正文展示）。
     * @param string $resetUrl 拼好的重置链接（完整 URL）。
     * @return bool 是否成功送达。
     */
    public static function sendUserPasswordResetMail($email, array $lang, array $user, $resetUrl)
    {
        if ($email === '' || $email === null) {
            return false;
        }

        $siteUrl = rtrim(ROOT_URL, '/');
        $userEmail = isset($user['email']) ? $user['email'] : '';

        $body = $userEmail . (isset($lang['user_password_reset_body_0']) ? $lang['user_password_reset_body_0'] : '');
        $body .= $resetUrl . (isset($lang['user_password_reset_body_1']) ? $lang['user_password_reset_body_1'] : '');
        $body .= Config::get('site.site_name', '') . '. ' . $siteUrl;

        $subject = isset($lang['user_password_reset_title']) ? $lang['user_password_reset_title'] : '';
        $debugTraces = null;
        $result = Mail::sendMailResult($email, $subject, $body, $resetUrl, $debugTraces, 10);
        if (empty($result['success'])) {
            \Dou\Core\Infra\Log\Log::error('Password reset email delivery failed', array(
                'channel' => 'mail',
                'category' => empty($result['configuration_error']) ? 'delivery' : 'configuration',
                'smtp_code' => isset($result['smtp_code']) ? (int) $result['smtp_code'] : 0,
                'request_id' => \Dou\Core\Web\Http\ApiResponse::requestId(),
            ));
            return false;
        }

        return true;
    }

    /**
     * 站点订单邮件发送成功后的扩展抄送（事件监听）。
     *
     * 当 `param.mail_order_payment_cc` 为有效邮箱时，向其抄送一封订单摘要。
     *
     * @param array $payload 来自 `ORDER_PAYMENT_SITE_MAIL_SENT` 的 payload，需含 `order` 数组。
     * @return void
     */
    public static function onOrderPaymentSiteMailSent($payload)
    {
        $cc = trim(Config::get('param.mail_order_payment_cc', ''));
        if ($cc === '' || !filter_var($cc, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        if (!is_array($payload)) {
            return;
        }

        $order = isset($payload['order']) && is_array($payload['order']) ? $payload['order'] : array();
        $sn = isset($order['order_sn']) ? $order['order_sn'] : '';

        $subject = '订单支付通知（抄送）：' . $sn;
        $body = '订单号：' . htmlspecialchars($sn, ENT_QUOTES, 'UTF-8') . '<br/>';
        if (isset($order['order_amount'])) {
            $amountFormat = Util::formatCurrency(currency()->orderAmount($order), currency()->contextForOrder($order));
            $body .= '金额：' . htmlspecialchars($amountFormat, ENT_QUOTES, 'UTF-8') . '<br/>';
        }
        if (isset($order['created_at'])) {
            $body .= '下单时间：' . (is_numeric($order['created_at']) ? date('Y-m-d H:i:s', (int) $order['created_at']) : $order['created_at']) . '<br/>';
        }

        $altBody = strip_tags(str_replace('<br/>', "\n", $body));

        self::deliver($cc, $subject, $body, $altBody);
    }

    /**
     * 解析订单通知邮件用语言表。
     *
     * 付款事件可能在后台（人工收款核验）或 CLI（定时任务补单）上下文中触发，
     * 此时 LangBag 为后台语言包，缺 `order_success` / `order_sn` 等前台订单文案，
     * 直接拼装会产出「：订单号」这类缺标签邮件。缺失时按站点默认语言包
     * 重建前台语言表，保证对外通知文案完整；前台请求走快速路径不重复加载。
     *
     * @param array $lang 当前请求语言包。
     * @return array 订单邮件用语言表（前台文案优先）。
     */
    private static function orderMailLang(array $lang)
    {
        if (isset($lang['order_sn']) && isset($lang['order_success'])) {
            return $lang;
        }

        $ledger = (array) Config::get('module', array());
        $allModules = isset($ledger['all_module']) ? (array) $ledger['all_module'] : array();
        $pack = (string) Config::get('site.language.default', '');
        $pack = $pack !== '' ? $pack : 'zh_cn';

        $_LANG = array();
        $manifest = new ModuleLanguageManifest();
        foreach ((array) $manifest->build($allModules, $pack) as $file) {
            require $file;
        }

        return array_replace($lang, $_LANG);
    }

    /**
     * 统一调用 `Mail::sendMail`，便于日后接入日志/队列。
     *
     * @param mixed $to 收件人。
     * @param string $subject 主题。
     * @param string $body 正文（HTML）。
     * @param string $altBody 纯文本备用正文。
     * @return string|null `Mail::sendMail` 的返回值（success 或 null）。
     */
    private static function deliver($to, $subject, $body, $altBody)
    {
        return Mail::sendMail($to, $subject, $body, $altBody);
    }
}
