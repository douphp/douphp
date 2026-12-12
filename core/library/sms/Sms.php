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

namespace Dou\Vendor\Sms;

use Dou\Vendor\Sms\Src\Alisms;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 短信服务统一入口（门面）。
 *
 * 默认走阿里云通道（{@see Alisms}）。业务侧由此入口创建实例，
 * 内部所需配置通过 helper / Config 即用即取。
 */
class Sms
{
    /**
     * 创建短信客户端实例。
     *
     * @param string $client          客户端标识（web/miniprogram/api）。
     * @param string $storageSmsToken miniprogram/api 模式下用于校验的 token。
     * @param string $accessKeyId     可选覆盖：阿里云 AccessKeyId。
     * @param string $accessKeySecret 可选覆盖：阿里云 AccessKeySecret。
     * @param string $signName        可选覆盖：短信签名。
     * @param bool|null $security     是否启用 HTTPS，默认跟随站点协议。
     * @return Alisms
     */
    public function createClient($client = 'web', $storageSmsToken = '', $accessKeyId = '', $accessKeySecret = '', $signName = '', $security = null)
    {
        return new Alisms($client, $storageSmsToken, $accessKeyId, $accessKeySecret, $signName, $security);
    }

    /**
     * 一站式发送短信。
     *
     * @param mixed $phoneNumber   接收手机号。
     * @param mixed $templateCode  模板 CODE。
     * @param mixed $templateParam 模板参数（数组）。
     * @return mixed `success` 表示成功，其它为错误信息字符串/原始返回码。
     */
    public static function sendSms($phoneNumber, $templateCode, $templateParam)
    {
        $factory = new self();
        $client = $factory->createClient();
        return $client->sendSms($phoneNumber, $templateCode, $templateParam);
    }
}
