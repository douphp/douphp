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

namespace Dou\Admin\Controller\Nav;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Request\Nav\NavFormRequest;
use Dou\Admin\Service\Nav\NavService;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Support\Util;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 主导航
 */
class NavController extends BaseController
{
    /** @var NavService */
    private $navService;

    /**
     * @param NavService $navService
     */
    public function __construct(NavService $navService)
    {
        $this->navService = $navService;
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $type = $request->alpha('type', 'middle');
        $listData = $this->navService->buildNavListData($type);
        return $this->view('nav.htm', [
            'ur_here' => lang('nav'),
            'page_actions' => array(
                array('href' => route('admin.nav.create'), 'text' => lang('nav_create'), 'style' => ''),
            ),
            'rec' => 'default',
            'type' => $type,
            'nav_list' => $listData['nav_list'],
        ]);
    }

    /**
     * @return Response
     */
    public function create()
    {
        $defaultData = $this->navService->buildNavDefaultData();
        $listData = $this->navService->buildNavListData('middle');
        $langFormState = $this->languageDraft()->buildFormState('nav', '');
        return $this->view('nav.htm', [
            'ur_here' => lang('nav'),
            'page_actions' => array(
                array('href' => route('admin.nav'), 'text' => lang('nav_list'), 'style' => ''),
            ),
            'rec' => 'create',
            'nav_info' => $defaultData['nav_info'],
            'catalog_list' => $this->navService->buildNavTargetList('', '', 'nav'),
            'nav_list' => $listData['nav_list'],
            'btn_lang' => $langFormState['btn_lang'],
            'lang_drafts' => $langFormState['lang_drafts'],
        ]);
    }

    /**
     * @param NavFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function store(NavFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();
        $openIcon = (string) Config::get('site.open_icon', '');
        $newId = $this->navService->insert($data, $openIcon);

        $navType = isset($data['type']) && $data['type'] !== '' ? $data['type'] : 'middle';
        $backUrl = Util::normalizeQueryString(route('admin.nav', array('type' => $navType)));
        return redirect(route('admin.nav.edit', array('id' => $newId)))
            ->with('success', lang('nav_add_succes'), $backUrl, lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function edit(Request $request)
    {
        $id = $request->integer('id', 0);
        if ($id <= 0) {
            throw new DomainException(lang('illegal'), route('admin.nav'));
        }

        $navInfo = $this->navService->buildNavEditData($id);
        if ($navInfo === null) {
            throw new DomainException(lang('illegal'), route('admin.nav'));
        }

        $listData = $this->navService->buildNavListData($navInfo['type'], (string) $id);
        $langFormState = $this->languageDraft()->buildFormState('nav', $id);
        return $this->view('nav.htm', [
            'ur_here' => lang('nav'),
            'page_actions' => array(
                array('href' => route('admin.nav'), 'text' => lang('nav_list'), 'style' => ''),
            ),
            'rec' => 'edit',
            'catalog_list' => $this->navService->buildNavTargetList($navInfo['module'], $navInfo['guide'], 'nav'),
            'nav_list' => $listData['nav_list'],
            'nav_info' => $navInfo,
            'btn_lang' => $langFormState['btn_lang'],
            'lang_drafts' => $langFormState['lang_drafts'],
        ]);
    }

    /**
     * @param NavFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function update(NavFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();
        $openIcon = (string) Config::get('site.open_icon', '');
        $this->navService->update($data, $openIcon);

        $navType = isset($data['type']) && $data['type'] !== '' ? $data['type'] : 'middle';
        $backUrl = Util::normalizeQueryString(route('admin.nav', array('type' => $navType)));
        return redirect(route('admin.nav.edit', array('id' => (int) $data['id'])))
            ->with('success', lang('nav_edit_succes'), $backUrl, lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function navSelect(Request $request)
    {
        $type = $request->input('type') ? trim($request->input('type')) : 'middle';
        $id = trim((string) $request->input('id'));

        return $this->response($this->navService->buildNavParentSelectHtml($type, $id));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function destroy(Request $request)
    {
        $id = $request->integer('id', 0);
        if ($id <= 0) {
            throw new DomainException(lang('illegal'), route('admin.nav'));
        }

        $result = $this->navService->delete($id, $request->post());

        return $this->respondDeleteResult($result);
    }
}
