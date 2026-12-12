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

namespace Dou\Admin\Controller\Language;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Request\Language\LanguageValueFormRequest;
use Dou\Admin\Service\Language\LanguageValueService;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台多语言字段 AJAX 控制器
 */
class ValueController extends BaseController
{
    /** @var LanguageValueService */
    private $languageValueService;

    /**
     * @param LanguageValueService $languageValueService
     */
    public function __construct(LanguageValueService $languageValueService)
    {
        $this->languageValueService = $languageValueService;
    }

    /**
     * @return void
     */
    public function index()
    {
        // AJAX controller, no template assignments needed
    }

    /**
     * @param LanguageValueFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function store(LanguageValueFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();
        $result = $this->languageValueService->saveValue($data);

        return $this->json($result);
    }

    /**
     * @param LanguageValueFormRequest $formRequest
     * @return \Dou\Core\Web\Http\JsonResponse
     */
    public function value(LanguageValueFormRequest $formRequest)
    {
        $data = $formRequest->validated();
        $result = $this->languageValueService->buildValueData($data);

        return $this->json($result);
    }
}
