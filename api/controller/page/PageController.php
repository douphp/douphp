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

namespace Dou\Api\Controller\Page;

use Dou\Api\Controller\BaseController;
use Dou\Core\Facade\RouteId;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\ApiResponse;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;
use Dou\Front\Service\Page\PageService as FrontPageService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 单页 API（共用前台 PageService）
 */
class PageController extends BaseController
{
    /** @var FrontPageService */
    private $pageService;

    /**
     * @param FrontPageService $pageService
     */
    public function __construct(FrontPageService $pageService)
    {
        $this->pageService = $pageService;
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $id = RouteId::page($request->input('id'), $request->input('slug'));
        if ($id == -1) {
            throw new DomainException(lang('page_wrong'));
        }

        $data = $this->pageService->buildPageApiData($id);
        if (!$data) {
            throw new DomainException(lang('page_wrong'));
        }

        return ApiResponse::success($data);
    }
}
