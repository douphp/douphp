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

namespace Dou\Vendor\Mail;

use Dou\Core\Foundation\Configuration\Config;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * PHPMailer 加载与全站统一发信入口。
 */
class Mail {

    /**
     * @return \PHPMailer
     */
    public function createMailer() {
        require_once LIBRARY_PATH . 'mail/src/PhpMailer.php';
        require_once LIBRARY_PATH . 'mail/src/Smtp.php';
        return new \PHPMailer();
    }

    /**
     * 发送邮件（SMTP 或 PHP mail，由站点配置决定）。
     *
     * @param mixed  $mailto  收件人地址。
     * @param string $subject 邮件主题。
     * @param string $body    邮件正文（HTML）。
     * @param string $altBody 非 HTML 客户端显示的纯文本备用正文。
     * @return string|null 成功返回 success，失败或未发送时返回 null。
     */
    public static function sendMail($mailto, $subject = '', $body = '', $altBody = '') {
        $result = self::sendMailResult($mailto, $subject, $body, $altBody);
        return !empty($result['success']) ? 'success' : null;
    }

    /**
     * 发送邮件并返回结构化结果（成功与否 + 失败时的错误信息）。
     *
     * 供需要向用户反馈发送结果（如后台「测试邮件」）的调用方使用；
     * 语义与 {@see sendMail} 完全一致，仅返回值更丰富。
     *
     * @param mixed  $mailto  收件人地址。
     * @param string $subject 邮件主题。
     * @param string $body    邮件正文（HTML）。
     * @param string $altBody 非 HTML 客户端显示的纯文本备用正文。
     * @param array|null $debugTraces 引用变量：非 null 时收集 SMTP 调试链路（调试级别 2），
     *                                键为整数序号、值为 "level=N 消息" 字符串。
     * @param int $timeout SMTP socket 超时（秒），默认 30；须小于 PHP 的 max_execution_time，
     *                     否则请求会被 PHP 强制中断，前端只能拿到失败而邮件可能已投递。
     * @return array 发送结果，失败时可能附带配置错误标记或 SMTP 状态码。
     */
    public static function sendMailResult($mailto, $subject = '', $body = '', $altBody = '', &$debugTraces = null, $timeout = 30) {
        if (Config::get('site.mail_service', false)) {
            if (!Config::get('site.mail_host') || !Config::get('site.mail_username')) {
                return array('success' => false, 'error' => 'SMTP configuration incomplete', 'configuration_error' => true);
            }
            $mailFactory = new self();
            $mail = $mailFactory->createMailer();

            if (!$mail) {
                return array('success' => false, 'error' => 'Mailer init failed', 'configuration_error' => true);
            }

            // 若调用方传入 debugTraces 引用，开启 SMTP 调试采集
            $collectDebug = ($debugTraces !== null);
            if ($collectDebug) {
                $debugTraces = array();
                $mail->SMTPDebug = 2;
                $mail->Debugoutput = function ($str, $level) use (&$debugTraces) {
                    $debugTraces[] = '[level=' . $level . '] ' . rtrim($str);
                };
            }

            $mail->CharSet = "UTF-8";                              // 设定邮件编码
            $mail->isSMTP();                                      // 设定使用SMTP服务

            $mailPort = (int) Config::get('site.mail_port', 25);      // SMTP服务器的端口号
            $mailSsl = (bool) Config::get('site.mail_ssl', false);    // 是否使用SSL安全协议

            // 端口与加密方式必须匹配，否则连上了也建不了 SMTP 会话：465 是隐式 SSL 端口，
            // 明文连接会被服务端直接断开（收不到 220 欢迎语）；587 走 STARTTLS，强制 SSL
            // 同样握手失败。这里提前拦下这类自相矛盾的配置，避免 PHPMailer 把「服务端
            // 断连」一路误报成「认证失败」，让人无从排查。
            if ($mailPort === 465 && !$mailSsl) {
                return array('success' => false, 'error' => '端口 465 为隐式 SSL 端口，请勾选「使用SSL安全协议」后重试', 'configuration_error' => true);
            }
            if ($mailPort === 587 && $mailSsl) {
                return array('success' => false, 'error' => '端口 587 使用 STARTTLS 加密，请取消勾选「使用SSL安全协议」后重试', 'configuration_error' => true);
            }

            $mail->Host = Config::get('site.mail_host', '');          // SMTP服务器
            $mail->SMTPAuth = true;                               // 启用SMTP验证功能
            $mail->Username = Config::get('site.mail_username', '');  // SMTP服务器用户名
            $mail->Password = Config::get('site.mail_password', '');  // SMTP服务器密码
            if ($mailSsl) {
                $mail->SMTPSecure = 'ssl';                        // 安全协议，可以注释掉
            }
            $mail->Port = $mailPort;                              // SMTP服务器的端口号
            $mail->Timeout = max(1, (int) $timeout);              // PHPMailer 默认 300s，超过 PHP 执行时限会导致请求被中断

            $mail->From = Config::get('site.mail_username', '');      // 发件人地址
            $mail->FromName = Config::get('site.site_name', '');      // 发件人姓名
            $mail->addAddress($mailto, '');                       // 收件地址，可选指定收件人姓名

            $mail->isHTML(true);                                  // 是否HTML格式邮件

            $mail->Subject = $subject;                            // 邮件标题
            $mail->Body = $body;                               // 邮件内容

            // 邮件正文不支持HTML的备用显示
            $mail->AltBody = $altBody;

            if ($mail->send()) {
                return array('success' => true, 'error' => '');
            }
            $smtp = $mail->getSMTPInstance()->getError();
            $smtpCode = isset($smtp['smtp_code']) ? (int) $smtp['smtp_code'] : 0;
            return array('success' => false, 'error' => (string) $mail->ErrorInfo, 'smtp_code' => $smtpCode);
        }

        // 主题 / 发件人名称按 RFC 2047 编码，避免中文等非 ASCII 文本在邮件头里乱码
        $subject = self::encodeMimeHeader($subject);
        $fromName = self::encodeMimeHeader(Config::get('site.site_name', ''));
        $header = "From: " . $fromName . " <" . Config::get('site.mail_username', '') . ">\n";
        $header .= "Return-Path: <" . Config::get('site.mail_username', '') . ">\n";   // 防止被当做垃圾邮件
        $header .= "MIME-Version: 1.0\n";
        $header .= "Content-type: text/html; charset=utf-8\n";         // 邮件内容为utf-8编码
        $header .= "Content-Transfer-Encoding: 8bit\r\n";              // 注意header的结尾，只有这个后面有\r
        ini_set('sendmail_from', Config::get('site.mail_username', ''));           // 解决mail的一个bug
        $body = wordwrap($body, 70);                                   // 每行最多70个字符,这个是mail方法的限制
        if (mail($mailto, $subject, $body, $header)) {
            return array('success' => true, 'error' => '');
        }
        $lastError = error_get_last();
        return array('success' => false, 'error' => $lastError ? (string) $lastError['message'] : '');
    }

    /**
     * RFC 2047 编码邮件头字段（主题 / 发件人显示名）。
     *
     * 邮件头只允许 ASCII，中文等非 ASCII 文本必须编码为 encoded-word，否则收件客户端会显示乱码。
     * 优先用 mbstring（自动按行宽折叠长文本），不可用时回退到 base64 编码字。
     *
     * @param string $value 原始文本（UTF-8）。
     * @return string 纯 ASCII 时原样返回；否则返回 encoded-word。
     */
    private static function encodeMimeHeader($value)
    {
        $value = (string) $value;
        if ($value === '' || !preg_match('/[\x80-\xFF]/', $value)) {
            return $value;
        }

        if (function_exists('mb_encode_mimeheader')) {
            $prevEncoding = mb_internal_encoding();
            mb_internal_encoding('UTF-8');
            $encoded = mb_encode_mimeheader($value, 'UTF-8', 'B', "\n");
            mb_internal_encoding($prevEncoding);
            return $encoded;
        }

        // 兜底：base64 编码字（短文本足够；无 mbstring 时不再按行折叠）
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
