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

namespace Dou\Admin\Controller\Product;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Request\Product\CategoryFormRequest;
use Dou\Admin\Service\Product\CategoryService;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台商品分类控制器
 *
 * 格式校验由 CategoryFormRequest 完成（Action 注入按方法名绑定 scene），失败时抛出 DomainException；
 * 业务规则阻断由 Service 抛出 DomainException；
 * 两者统一由入口文件的全局处理器捕获并调用 `$context->message->respond()` 输出。
 */
class CategoryController extends BaseController
{
    /** @var CategoryService */
    private $categoryService;

    /**
     * @param CategoryService $categoryService
     */
    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    /**
     * 分类列表
     *
     * @return Response
     */
    public function index()
    {
        return $this->view('product_category.htm', [
            'ur_here' => lang('product_category'),
            'page_actions' => array(
                array('href' => route('admin.product.category.create'), 'text' => lang('product_category_create'), 'style' => 'add'),
            ),
            'rec' => 'default',
            'product_category' => $this->categoryService->flat(),
        ]);
    }

    /**
     * 添加表单
     *
     * @return Response
     */
    public function create()
    {
        $langFormState = $this->languageDraft()->buildFormState('product_category', '');
        return $this->view('product_category.htm', [
            'ur_here' => lang('product_category_create'),
            'page_actions' => array(
                array('href' => route('admin.product.category'), 'text' => lang('product_category'), 'style' => ''),
            ),
            'rec' => 'create',
            'product_category' => $this->categoryService->flat(),
            'cat_info' => $this->categoryService->buildCategoryDefaultData(),
            'btn_lang' => $langFormState['btn_lang'],
            'lang_drafts' => $langFormState['lang_drafts'],
        ]);
    }

    /**
     * 提交新增
     *
     * 字段白名单与校验规则定义在 CategoryFormRequest::rules()。
     * Action 注入会按方法名自动绑定 scene=store。
     *
     * @param CategoryFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function store(CategoryFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();

        $newCatId = $this->categoryService->insert($data, (int) auth('admin')->id());

        return redirect(route('admin.product.category.edit', array('id' => $newCatId)))
            ->with('success', lang('product_category_add_succes'), route('admin.product.category'), lang('back_to_list'));
    }

    /**
     * 编辑表单
     *
     * @param Request $request
     * @return Response
     */
    public function edit(Request $request)
    {
        $catId = $request->integer('id', 0);
        if ($catId <= 0) {
            throw new DomainException(lang('illegal'), route('admin.product.category'));
        }

        $catInfo = $this->categoryService->buildCategoryEditData($catId);
        if ($catInfo === null) {
            throw new DomainException(lang('illegal'), route('admin.product.category'));
        }

        $langFormState = $this->languageDraft()->buildFormState('product_category', $catId);
        return $this->view('product_category.htm', [
            'ur_here' => lang('product_category_edit'),
            'page_actions' => array(
                array('href' => route('admin.product.category'), 'text' => lang('product_category'), 'style' => ''),
            ),
            'rec' => 'edit',
            'cat_info' => $catInfo,
            'product_category' => $this->categoryService->flat($catId),
            'btn_lang' => $langFormState['btn_lang'],
            'lang_drafts' => $langFormState['lang_drafts'],
        ]);
    }

    /**
     * 提交更新
     *
     * 字段白名单与校验规则定义在 CategoryFormRequest::rules()。
     * Action 注入会按方法名自动绑定 scene=update。
     *
     * @param CategoryFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function update(CategoryFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();

        $this->categoryService->update($data, (int) auth('admin')->id());

        return redirect(route('admin.product.category.edit', array('id' => (int) $data['category_id'])))
            ->with('success', lang('product_category_edit_succes'), route('admin.product.category'), lang('back_to_list'));
    }

    /**
     * 删除
     *
     * @param Request $request
     * @return Response
     */
    public function destroy(Request $request)
    {
        $catId = $request->integer('id', 0);
        if ($catId <= 0) {
            throw new DomainException(lang('illegal'), route('admin.product.category'));
        }

        $result = $this->categoryService->delete($catId, $request->post());
        return $this->respondDeleteResult($result);
    }
}
