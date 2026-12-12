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

namespace Dou\Front\Controller\Llms;

use Dou\Core\Foundation\Configuration\Config;
use Dou\Front\Controller\BaseController;
use Dou\Front\Service\Llms\LlmsService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * LLMs 文本文件控制器
 */
class LlmsController extends BaseController
{
    /** @var LlmsService */
    private $llmsService;

    /**
     * @param LlmsService $llmsService
     */
    public function __construct(LlmsService $llmsService)
    {
        $this->llmsService = $llmsService;
    }

    public function index()
    {
        if (!intval(Config::get('site.llms', ''))) {
            return $this->response('');
        }

        return $this->response($this->llmsService->buildLlmsText(), 200, array('Content-Type' => 'text/plain; charset=utf-8'));
    }
}
