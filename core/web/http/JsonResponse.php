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

namespace Dou\Core\Web\Http;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * JSON 响应。
 *
 * 默认带 JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES：中文按 UTF-8 直出（不转 \uXXXX）、
 * 斜杠不转义（不写成 \/），输出更小且与现代 API 客户端预期一致。调用方可显式传 $encodeOptions 覆盖。
 */
class JsonResponse extends Response
{
    /** @var mixed */
    protected $data;

    /** @var int */
    protected $encodeOptions;

    /**
     * @param mixed $data 可 json_encode 的数据
     * @param int $statusCode
     * @param int $encodeOptions json_encode 选项位，默认 UNESCAPED_UNICODE|UNESCAPED_SLASHES
     */
    public function __construct($data, $statusCode = 200, $encodeOptions = null)
    {
        if ($encodeOptions === null) {
            $encodeOptions = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        }
        $this->data = $data;
        $this->encodeOptions = (int) $encodeOptions;
        parent::__construct('', (int) $statusCode);
        $charset = defined('DOU_CHARSET') ? DOU_CHARSET : 'utf-8';
        $this->setHeader('Content-Type', 'application/json; charset=' . $charset);
    }

    /**
     * @return string
     */
    public function encodeContent()
    {
        $json = json_encode($this->data, $this->encodeOptions);
        if ($json === false) {
            return '{"code":500,"msg":"json_encode_failed"}';
        }

        return $json;
    }

    /**
     * @return void
     */
    public function send()
    {
        $this->setContent($this->encodeContent());
        parent::send();
    }
}
