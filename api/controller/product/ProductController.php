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

namespace Dou\Api\Controller\Product;

use Dou\Api\Controller\BaseController;
use Dou\Core\Facade\RouteId;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Foundation\Extension\Module;
use Dou\Core\Support\Util;
use Dou\Core\Web\Http\ApiResponse;
use Dou\Core\Web\Http\Request;
use Dou\Front\Model\Product\Product;
use Dou\Front\Model\Product\ProductCategory;
use Dou\Front\Service\Product\ProductService as FrontProductService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 小程序商品详情控制器
 */
class ProductController extends BaseController
{
    /** @var FrontProductService */
    private $productService;

    /**
     * @param FrontProductService $productService
     */
    public function __construct(FrontProductService $productService)
    {
        $this->productService = $productService;
    }

    public function index(Request $request)
    {
        $categoryIdInput = $this->categoryListRequestId($request);
        $catId = RouteId::category('product_category', $categoryIdInput, $request->input('category_slug'));
        if ($catId == -1) {
            throw new DomainException(lang('page_wrong'));
        }

        // 显式传 id=0 表示全部分类（如小程序首页全量分页）；未传 id 仍回退第一个分类
        $allCategories = ((string) $categoryIdInput === '0');

        $archive = Util::parseArchive($request->input('year'), $request->input('month'));
        if ($archive) {
            $catId = 0;
        }

        $pageSize = 6;
        $data = $this->productService->buildProductListData(
            $catId,
            $request->integer('page', 1),
            $pageSize,
            $request->integer('brand_id'),
            $request->input('by'),
            $request->input('sort'),
            $archive,
            true,
            (int) auth('api')->id(),
            $allCategories
        );

        $cateInfo = Product::categoryInfo($catId);

        $data['title'] = Product::categoryLabel($cateInfo, Product::tableName());
        $data['category_id'] = $catId;
        $data['product_category'] = ProductCategory::tree($catId);

        return ApiResponse::success($data);
    }

    public function show(Request $request)
    {
        $id = RouteId::column('product', $request->input('id'), $request->input('category_slug'), $request->input('slug'));
        if ($id == -1) {
            throw new DomainException(lang('page_wrong'));
        }

        $product = $this->productService->buildProductShowData($id, (int) auth('api')->id());
        if (!$product) {
            throw new DomainException(lang('page_wrong'));
        }

        $data = array(
            'title' => lang('product_detail'),
            'product' => $product,
            'open' => array(
                'order' => Config::get('features.order', false),
            ),
        );

        $coupon = Module::make('coupon');
        if ($coupon) {
            $data['coupon_list'] = $coupon->getCouponList((int) auth('api')->id(), array(
                'module' => 'product',
                'item_id' => isset($product['id']) ? (int) $product['id'] : 0,
                'category_ids' => Product::categoryPath(isset($product['category_id']) ? (int) $product['category_id'] : 0),
            ));
        }

        $downloadRelations = Module::make('download.download_relation');
        if ($downloadRelations) {
            $data['related_downloads'] = $downloadRelations->downloadsForTarget('product', $id, false);
        }

        return ApiResponse::success($data);
    }

    public function attributeList(Request $request)
    {
        $id = RouteId::column('product', $request->input('id'), $request->input('category_slug'), $request->input('slug'));
        if ($id == -1) {
            throw new DomainException(lang('page_wrong'));
        }

        $attributeData = json_decode(str_replace('\\', '', $request->input('attribute_data')), true);
        if (!is_array($attributeData)) {
            $attributeData = array();
        }

        $attribute = Module::make('attribute');
        if (!$attribute) {
            return ApiResponse::success(array());
        }
        $data = $this->productService->buildApiAttributeData($id, (int) auth('api')->id(), $attributeData, $attribute);
        if (empty($data)) {
            return ApiResponse::success(array());
        }
        return ApiResponse::success($data);
    }
}
