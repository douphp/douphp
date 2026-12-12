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

namespace Dou\Vendor\Sms\Src;

use Dou\Core\Service\BaseService;
use Dou\Core\Infra\Log\Log;
use Dou\Core\Web\Http\Client;
use Dou\Core\Foundation\Configuration\Config;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 阿里云短信服务实现。
 *
 * 由 {@see \Dou\Vendor\Sms\Sms} 门面创建实例使用，业务侧不直接 `new`。
 */
class Alisms extends BaseService
{
    /** @var string 请参阅 https://ak-console.aliyun.com/ 取得您的AK信息 */
    protected $accessKeyId;

    /** @var string 为空时默认跟主图在一个目录 */
    protected $accessKeySecret;

    /** @var string 短信签名，应严格按"签名名称"填写 */
    protected $signName;

    /** @var bool 是否启用https */
    protected $security;

    /**
     * 执行__construct操作。
     *
     * @param string $client 参数client。
     * @param string $storageSmsToken 参数storageSmsToken。
     * @param string $accessKeyId 参数accessKeyId。
     * @param string $accessKeySecret 参数accessKeySecret。
     * @param string $signName 参数signName。
     * @param bool|null $security 是否启用 HTTPS，默认跟随站点协议。
     * @return void 返回结果。
     */
    function __construct($client = 'web', $storageSmsToken = '', $accessKeyId = '', $accessKeySecret = '', $signName = '', $security = null) {
        $this->accessKeyId = $accessKeyId ? $accessKeyId : Config::get('param.sms_accessKeyId');
        $this->accessKeySecret = $accessKeySecret ? $accessKeySecret : Config::get('param.sms_accessKeySecret');
        $this->signName = $signName ? $signName : Config::get('param.sms_SignName');
        $this->security = $security === null ? (defined('IS_HTTPS') && IS_HTTPS) : (bool) $security;
    }

    /**
     * 执行sendSms操作。
     *
     * @param mixed $phone_number 参数phone_number。
     * @param mixed $TemplateCode 参数TemplateCode。
     * @param mixed $TemplateParam 参数TemplateParam。
     * @return mixed 返回结果。
     */
    function sendSms($phone_number, $TemplateCode, $TemplateParam) {
        $result = $this->sendSmsResult($phone_number, $TemplateCode, $TemplateParam);
        return $result['status'] === 'success' ? 'success' : $result['message'];
    }

    /**
     * 发送短信并返回可用于业务提示的结果。
     *
     * @param string $phone_number 收件手机号
     * @param string $TemplateCode 短信模板
     * @param array $TemplateParam 模板参数
     * @return array 发送结果
     */
    public function sendSmsResult($phone_number, $TemplateCode, $TemplateParam) {
        if (!$this->accessKeyId || !$this->accessKeySecret || !$this->signName || !$TemplateCode) {
            Log::error('Sms configuration incomplete', array('channel' => 'sms', 'provider' => 'aliyun'));
            return array('status' => 'unavailable', 'message' => '短信服务暂不可用');
        }

        $params = array ();

        // *** 需用户填写部分 ***
        // 必填：是否启用https
        $security = $this->security;

        // 必填: 请参阅 https://ak-console.aliyun.com/ 取得您的AK信息
        $accessKeyId = $this->accessKeyId;
        $accessKeySecret = $this->accessKeySecret;

        // 必填: 短信接收号码
        $params["PhoneNumbers"] = $phone_number;

        // 必填: 短信签名，应严格按"签名名称"填写，请参考: https://dysms.console.aliyun.com/dysms.htm#/develop/sign
        $params["SignName"] = $this->signName;

        // 必填: 短信模板Code，应严格按"模板CODE"填写, 请参考: https://dysms.console.aliyun.com/dysms.htm#/develop/template
        $params["TemplateCode"] = $TemplateCode;

        // 必填: 下发的参数, 数组形式
        $params['TemplateParam'] = $TemplateParam;

        // 可选: 设置发送短信流水号
        $params['OutId'] = "12345";

        // 可选: 上行短信扩展码, 扩展码字段控制在7位或以下，无特殊需求用户请忽略此字段
        $params['SmsUpExtendCode'] = "1234567";

        // *** 需用户填写部分结束, 以下代码若无必要无需更改 ***
        if(!empty($params["TemplateParam"]) && is_array($params["TemplateParam"])) {
            $params["TemplateParam"] = json_encode($params["TemplateParam"], JSON_UNESCAPED_UNICODE);
        }

        // 此处可能会抛出异常，注意catch
        $content = $this->request(
            $accessKeyId,
            $accessKeySecret,
            "dysmsapi.aliyuncs.com",
            array_merge($params, array(
                "RegionId" => "cn-hangzhou",
                "Action" => "SendSms",
                "Version" => "2017-05-25",
            )),
            $security
        );

        $code = isset($content->Code) ? (string) $content->Code : '';
        if ($code === 'OK') {
            return array('status' => 'success', 'message' => 'success');
        }

        $errors = array(
            'isv.MOBILE_NUMBER_ILLEGAL' => array('invalid_recipient', '手机号输入有误，请重新输入'),
            'isv.TEMPLATE_MISSING_PARAMETERS' => array('unavailable', '模板内容中的变量未全部赋值'),
            'isv.SMS_TEMPLATE_ILLEGAL' => array('unavailable', '短信模板不存在，或未经审核通过'),
            'isv.SMS_SIGNATURE_ILLEGAL' => array('unavailable', '签名不存在，或未经审核通过'),
            'isv.OUT_OF_SERVICE' => array('unavailable', '短信账户余额不足'),
            'isv.BUSINESS_LIMIT_CONTROL' => array('rate_limited', '短信发送频率超限'),
            'isv.AMOUNT_NOT_ENOUGH' => array('unavailable', '阿里云账户余额不足'),
        );
        Log::error('Sms provider rejected request', array(
            'channel' => 'sms',
            'provider' => 'aliyun',
            'code' => $code,
            'provider_request_id' => isset($content->RequestId) ? (string) $content->RequestId : '',
        ));
        $failure = isset($errors[$code]) ? $errors[$code] : array('failed', $code !== '' ? $code : '短信发送失败');
        return array('status' => $failure[0], 'message' => $failure[1]);
    }

    /**
     * 发送签名后的阿里云请求。
     *
     * @param mixed $accessKeyId 参数accessKeyId。
     * @param mixed $accessKeySecret 参数accessKeySecret。
     * @param mixed $domain 参数domain。
     * @param mixed $params 参数params。
     * @param bool|null $security 是否启用 HTTPS，默认跟随客户端。
     * @param string $method 参数method。
     * @return mixed 返回结果。
     */
    public function request($accessKeyId, $accessKeySecret, $domain, $params, $security=null, $method='POST') {
        $apiParams = array_merge(array (
            "SignatureMethod" => "HMAC-SHA1",
            "SignatureNonce" => uniqid(mt_rand(0,0xffff), true),
            "SignatureVersion" => "1.0",
            "AccessKeyId" => $accessKeyId,
            "Timestamp" => gmdate("Y-m-d\TH:i:s\Z"),
            "Format" => "JSON",
        ), $params);
        ksort($apiParams);

        $sortedQueryStringTmp = "";
        foreach ($apiParams as $key => $value) {
            $sortedQueryStringTmp .= "&" . $this->encode($key) . "=" . $this->encode($value);
        }

        $stringToSign = "{$method}&%2F&" . $this->encode(substr($sortedQueryStringTmp, 1));

        $sign = base64_encode(hash_hmac("sha1", $stringToSign, $accessKeySecret . "&",true));

        $signature = $this->encode($sign);

        $security = $security === null ? $this->security : (bool) $security;
        $url = ($security ? 'https' : 'http')."://{$domain}/";

        $result = Client::request($method, $url, "Signature={$signature}{$sortedQueryStringTmp}", array(
            'Content-Type: application/x-www-form-urlencoded',
            'x-sdk-client: php/2.0.0',
        ), array('timeout' => 5, 'connect_timeout' => 5, 'return_meta' => true));
        if (!empty($result['errno']) || empty($result['body'])) {
            Log::error('Sms transport failed', array(
                'channel' => 'sms',
                'provider' => 'aliyun',
                'http_status' => $result['http_code'],
                'errno' => $result['errno'],
            ));
            return false;
        }
        return json_decode((string) $result['body']);
    }

    /**
     * 执行encode操作。
     *
     * @param mixed $str 参数str。
     * @return mixed 返回结果。
     */
    private function encode($str)
    {
        $res = urlencode($str);
        $res = preg_replace("/\+/", "%20", $res);
        $res = preg_replace("/\*/", "%2A", $res);
        $res = preg_replace("/%7E/", "~", $res);
        return $res;
    }

}
