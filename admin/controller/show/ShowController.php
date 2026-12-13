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

namespace Dou\Admin\Controller\Show;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Request\Show\ShowFormRequest;
use Dou\Admin\Service\Show\ShowService;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台幻灯
 *
 * 格式校验由 ShowFormRequest 完成；业务与删除确认由 Service / DomainException 处理。
 */
class ShowController extends BaseController
{
    /** @var ShowService */
    private $showService;

    /**
     * @param ShowService $showService
     */
    public function __construct(ShowService $showService)
    {
        $this->showService = $showService;
    }

    /**
     * 列表 + 左侧新增表单（单页）。
     *
     * @return Response
     */
    public function index()
    {
        $type = SYSTEM_SIGN == 'api' ? 'miniprogram' : 'pc';

        $listData = $this->showService->buildShowListData($type);

        $langFormState = $this->languageDraft()->buildFormState('show', '');
        return $this->view('show.htm', [
            'ur_here' => lang('show'),
            'page_cue' => '<p>' . lang('show_cue') . '</p>',
            'rec' => 'default',
            'show_list' => $listData['list'],
            'btn_lang' => $langFormState['btn_lang'],
            'lang_drafts' => $langFormState['lang_drafts'],
            'show' => $this->showService->buildShowDefaultData(),
            'show_slots_cue' => $this->showService->buildSlotsCue(),
            'id' => '',
        ]);
    }

    /**
     * 与 index 同页；不改变单页交互。
     *
     * @return void
     */
    public function create()
    {
        return $this->index();
    }

    /**
     * 提交新增
     *
     * @param ShowFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function store(ShowFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();

        $type = SYSTEM_SIGN == 'api' ? 'miniprogram' : 'pc';

        $newId = $this->showService->insert($data, $type);

        return redirect(route('admin.show'))
            ->with('success', lang('show_add_succes'), route('admin.show'), lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function edit(Request $request)
    {
        $type = SYSTEM_SIGN == 'api' ? 'miniprogram' : 'pc';

        $id = $request->integer('id', 0);
        if ($id <= 0) {
            throw new DomainException(lang('illegal'), route('admin.show'));
        }

        $show = $this->showService->buildShowEditData($id);
        if ($show === null || empty($show)) {
            throw new DomainException(lang('illegal'), route('admin.show'));
        }

        $listData = $this->showService->buildShowListData($type);

        $langFormState = $this->languageDraft()->buildFormState('show', $id);
        return $this->view('show.htm', [
            'ur_here' => lang('show'),
            'page_cue' => '<p>' . lang('show_cue') . '</p>',
            'rec' => 'edit',
            'show_list' => $listData['list'],
            'id' => $id,
            'show' => $show,
            'show_slots_cue' => $this->showService->buildSlotsCue(),
            'btn_lang' => $langFormState['btn_lang'],
            'lang_drafts' => $langFormState['lang_drafts'],
        ]);
    }

    /**
     * 提交更新
     *
     * @param ShowFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function update(ShowFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();

        $this->showService->update($data);

        return redirect(route('admin.show'))
            ->with('success', lang('show_edit_succes'), route('admin.show'), lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function destroy(Request $request)
    {
        $id = $request->integer('id', 0);
        if ($id <= 0) {
            throw new DomainException(lang('illegal'), route('admin.show'));
        }

        $result = $this->showService->delete($id, $request->post());
        return $this->respondDeleteResult($result);
    }
}
