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

namespace Dou\Admin\Controller\Miniprogram;

use Dou\Admin\Controller\BaseController;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Admin\Request\Miniprogram\MiniprogramShowFormRequest;
use Dou\Admin\Service\Miniprogram\MiniprogramShowService;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 小程序幻灯（route=miniprogram/show/...）
 */
class ShowController extends BaseController
{
    /** @var MiniprogramShowService */
    private $miniprogramShowService;

    /**
     * @param MiniprogramShowService $miniprogramShowService
     */
    public function __construct(MiniprogramShowService $miniprogramShowService)
    {
        $this->miniprogramShowService = $miniprogramShowService;
    }

    /**
     * @return Response
     */
    public function index()
    {

        $listData = $this->miniprogramShowService->buildMiniprogramShowListData();
        return $this->view('miniprogram.htm', [
            'ur_here' => lang('miniprogram_show'),
            'rec' => 'show',
            'act' => 'default',
            'show_list' => $listData['show_list'],
            'show' => $this->miniprogramShowService->buildMiniprogramShowDefaultForm(),
            'id' => '',
        ]);
    }

    /**
     * @param MiniprogramShowFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function store(MiniprogramShowFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();
        $newId = $this->miniprogramShowService->storeShow($data);
        return redirect(route('admin.miniprogram.show.edit', array('id' => $newId)))
            ->with('success', lang('show_add_succes'), route('admin.miniprogram.show'), lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function edit(Request $request)
    {
        $id = $request->integer('id', 0);
        $show = $this->miniprogramShowService->buildMiniprogramShowEditData($id);
        if ($show === null) {
            throw new DomainException(lang('illegal'), route('admin.miniprogram.show'));
        }

        $listData = $this->miniprogramShowService->buildMiniprogramShowListData();
        return $this->view('miniprogram.htm', [
            'ur_here' => lang('miniprogram_show'),
            'rec' => 'show',
            'act' => 'edit',
            'show_list' => $listData['show_list'],
            'id' => $id,
            'show' => $show,
        ]);
    }

    /**
     * @param MiniprogramShowFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function update(MiniprogramShowFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();
        $this->miniprogramShowService->updateShow($data);
        return redirect(route('admin.miniprogram.show.edit', array('id' => (int)$data['id'])))
            ->with('success', lang('show_edit_succes'), route('admin.miniprogram.show'), lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function destroy(Request $request)
    {
        $id = $request->integer('id', 0);
        if ($id <= 0) {
            throw new DomainException(lang('illegal'), route('admin.miniprogram.show'));
        }

        $result = $this->miniprogramShowService->deleteShow($id, $request->post());
        return $this->respondDeleteResult($result);
    }
}
