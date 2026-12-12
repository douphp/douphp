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

namespace Dou\Admin\Controller\Metadata;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Request\Metadata\MetadataDraftRequest;
use Dou\Admin\Service\Metadata\MetadataDraftService;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 扩展字段抽屉草稿附件 AJAX 控制器。
 */
class DraftController extends BaseController
{
    /** @var MetadataDraftService */
    private $draftService;

    /**
     * @param MetadataDraftService $draftService
     */
    public function __construct(MetadataDraftService $draftService)
    {
        $this->draftService = $draftService;
    }

    /**
     * @param MetadataDraftRequest $formRequest
     * @return Response
     */
    public function upload(MetadataDraftRequest $formRequest)
    {
        try {
            return $this->json($this->draftService->upload($formRequest->validated()));
        } catch (DomainException $e) {
            return $this->json(array('ok' => false, 'message' => $e->getMessage()));
        }
    }

    /**
     * @param MetadataDraftRequest $formRequest
     * @return Response
     */
    public function release(MetadataDraftRequest $formRequest)
    {
        try {
            return $this->json($this->draftService->release($formRequest->validated()));
        } catch (DomainException $e) {
            return $this->json(array('ok' => false, 'message' => $e->getMessage()));
        }
    }
}
