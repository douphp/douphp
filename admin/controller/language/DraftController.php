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
use Dou\Admin\Request\Language\LanguageDraftRequest;
use Dou\Admin\Service\Language\LanguageDraftService;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 原生字段语言抽屉草稿图片 AJAX 控制器。
 */
class DraftController extends BaseController
{
    /** @var LanguageDraftService */
    private $draftService;

    /**
     * @param LanguageDraftService $draftService
     */
    public function __construct(LanguageDraftService $draftService)
    {
        $this->draftService = $draftService;
    }

    /**
     * @param LanguageDraftRequest $formRequest
     * @return Response
     */
    public function upload(LanguageDraftRequest $formRequest)
    {
        try {
            return $this->json($this->draftService->upload($formRequest->validated()));
        } catch (DomainException $e) {
            return $this->json(array('ok' => false, 'message' => $e->getMessage()));
        }
    }

    /**
     * @param LanguageDraftRequest $formRequest
     * @return Response
     */
    public function release(LanguageDraftRequest $formRequest)
    {
        try {
            return $this->json($this->draftService->release($formRequest->validated()));
        } catch (DomainException $e) {
            return $this->json(array('ok' => false, 'message' => $e->getMessage()));
        }
    }
}
