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
use Dou\Admin\Request\Miniprogram\MiniprogramNavFormRequest;
use Dou\Admin\Service\Menu\AdminNavResolver;
use Dou\Admin\Service\Miniprogram\MiniprogramNavService;
use Dou\Admin\Service\Miniprogram\MiniprogramService;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;
use Dou\Core\Web\Routing\RouteEntry;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 小程序导航（route=miniprogram/nav/...）
 */
class NavController extends BaseController
{
    /** @var MiniprogramNavService */
    private $miniprogramNavService;

    /**
     * @param MiniprogramNavService $miniprogramNavService
     */
    public function __construct(MiniprogramNavService $miniprogramNavService)
    {
        $this->miniprogramNavService = $miniprogramNavService;
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $type = $request->rec('type', 'miniprogram_top');

        $listData = $this->miniprogramNavService->buildMiniprogramNavListData($type);
        return $this->view('miniprogram.htm', [
            'ur_here' => lang('miniprogram_nav'),
            'page_actions' => array(
                array('href' => route('admin.miniprogram.nav.create', array('type' => $type)), 'text' => lang('nav_create'), 'style' => ''),
            ),
            'rec' => 'nav',
            'act' => 'default',
            'type' => $type,
            'type_name' => lang('miniprogram_nav_' . $type),
            'nav_list' => $listData['nav_list'],
            'nav' => $this->pageNav(),
        ]);
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function create(Request $request)
    {
        $type = $request->rec('type', 'miniprogram_top');

        $this->miniprogramNavService->buildMiniprogramNavCreateData($type);

        lang_set('order', '购物车');
        $langFormState = $this->languageDraft()->buildFormState('nav', '');
        return $this->view('miniprogram.htm', [
            'ur_here' => lang('miniprogram_nav'),
            'page_actions' => array(
                array('href' => route('admin.miniprogram.nav', array('type' => $type)), 'text' => lang('nav_list'), 'style' => ''),
            ),
            'rec' => 'nav',
            'act' => 'add',
            'type' => $type,
            'type_name' => lang('miniprogram_nav_' . $type),
            'catalog_list' => $this->miniprogramNavService->buildNavCatalogDefaultList(),
            'btn_lang' => $langFormState['btn_lang'],
            'lang_drafts' => $langFormState['lang_drafts'],
            'nav_info' => array('icon' => ''),
            'nav' => $this->pageNav(),
        ]);
    }

    /**
     * @param MiniprogramNavFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function store(MiniprogramNavFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();
        $newId = $this->miniprogramNavService->storeNav($data);
        $type = isset($data['type']) ? $data['type'] : 'miniprogram_top';
        $backUrl = route('admin.miniprogram.nav', array('type' => $type));
        return redirect(route('admin.miniprogram.nav.edit', array('id' => $newId, 'type' => $type)))
            ->with('success', lang('nav_add_succes'), $backUrl, lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function edit(Request $request)
    {
        $id = $request->integer('id', 0);
        $typeQuery = $request->rec('type');

        $editData = $this->miniprogramNavService->buildMiniprogramNavEditData($id, $typeQuery);
        if ($editData === null) {
            throw new DomainException(lang('illegal'), route('admin.miniprogram.nav'));
        }
        $nav_info = $editData['nav_info'];
        $type = $editData['type'];

        lang_set('order', '购物车');
        return $this->view('miniprogram.htm', [
            'ur_here' => lang('miniprogram_nav'),
            'page_actions' => array(
                array('href' => route('admin.miniprogram.nav', array('type' => $type)), 'text' => lang('nav_list'), 'style' => ''),
            ),
            'rec' => 'nav',
            'act' => 'edit',
            'type' => $type,
            'type_name' => lang('miniprogram_nav_' . $type),
            'catalog_list' => $editData['catalog_list'],
            'nav_info' => $nav_info,
            'nav' => $this->pageNav(),
        ]);
    }

    /**
     * @param MiniprogramNavFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function update(MiniprogramNavFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();
        $this->miniprogramNavService->updateNav($data);
        $type = isset($data['type']) ? $data['type'] : 'miniprogram_top';
        $backUrl = route('admin.miniprogram.nav', array('type' => $type));
        return redirect(route('admin.miniprogram.nav.edit', array('id' => (int)$data['id'], 'type' => $type)))
            ->with('success', lang('nav_edit_succes'), $backUrl, lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function destroy(Request $request)
    {
        $id = $request->integer('id', 0);
        if ($id <= 0) {
            throw new DomainException(lang('illegal'), route('admin.miniprogram.nav'));
        }

        $result = $this->miniprogramNavService->deleteNav($id, $request->post());
        return $this->respondDeleteResult($result);
    }

    /**
     * 页面级导航契约：默认走中央解析；api 签名下复刻旧 sub_cur='miniprogram_nav' 的抑制。
     *
     * 旧行为：api 端导航页不渲染子菜单（miniprogram.htm 不加 has-submenu）且侧栏不高亮。
     *
     * @return array
     */
    private function pageNav()
    {
        $entry = request()->routeEntry();
        $routeName = $entry instanceof RouteEntry ? (string) $entry->name : '';
        $overrides = (defined('SYSTEM_SIGN') && SYSTEM_SIGN === 'api')
            ? array('submenu' => null, 'sidebar' => null)
            : array();

        return AdminNavResolver::resolve($routeName, $overrides);
    }
}
