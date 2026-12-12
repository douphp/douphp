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

namespace Dou\Api\Service\Miniprogram;

use Dou\Core\Facade\DB;
use Dou\Core\Facade\Url;
use Dou\Core\Service\BaseService;
use Dou\Core\Service\Pricing\PricingService;
use Dou\Core\Support\CategoryIds;
use Dou\Core\Support\Str;
use Dou\Core\Support\Util;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 小程序通用列表查询。
 *
 * 接受任意带有 category_id / id / price 字段的模块表，返回小程序列表 ViewModel。
 */
class MiniprogramCatalogQuery extends BaseService
{
    /** @var PricingService */
    private $pricingService;

    /**
     * @param PricingService $pricingService
     */
    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }

    /**
     * @param string $module
     * @param string|int $catId
     * @param string|int $num
     * @param string $sort SQL ORDER BY 片段（已由调用方校验）
     * @return array
     */
    public function listing($module, $catId = '', $num = '', $sort = '')
    {
        $query = DB::table($module);

        if ($catId && $catId != 'ALL') {
            $categoryIdList = CategoryIds::subtree($module . '_category', $catId);
            if ($categoryIdList) {
                $query->where('category_id', 'IN', $categoryIdList);
            }
        }

        if ($module == 'product' || $module == 'article') {
            $query->where('status', 1);
        }

        $order = $sort ? $sort . ', id DESC' : 'id DESC';
        $query->order($order);

        if ($num) {
            $query->limit($num);
        }

        $rows = $query->select();
        $list = array();
        $i = 0;
        $priceDiscuss = lang('price_discuss');
        $auth = auth('api');
        $userId = $auth ? (int) $auth->id() : 0;

        foreach ((array) $rows as $row) {
            $i++;
            $price = isset($row['price']) ? floatval($row['price']) : 0;
            $stock = isset($row['stock']) ? intval($row['stock']) : 0;
            $sales = isset($row['sales']) ? intval($row['sales']) : 0;
            $denominator = $stock + $sales;
            $createdAtTs = isset($row['created_at']) ? Util::toTimestamp($row['created_at']) : null;
            $imageNumber = language()->langValue(isset($row['image']) ? $row['image'] : '', $module, isset($row['id']) ? (int) $row['id'] : 0, 'image');

            $list[] = array(
                'id' => isset($row['id']) ? $row['id'] : 0,
                'title' => isset($row['title']) ? $row['title'] : '',
                'name' => isset($row['name']) ? $row['name'] : '',
                'price' => $price > 0 ? Util::formatPrice($price) : $priceDiscuss,
                'sale_price' => $price > 0 ? $this->pricingService->salePrice($module, $row['id'], $userId, $row) : array(),
                'click' => isset($row['click']) ? $row['click'] : 0,
                'stock' => $stock,
                'sales' => $sales,
                'sales_percentage' => $denominator > 0 ? intval(($sales / $denominator) * 100) : 0,
                'created_at' => $createdAtTs !== null ? date('Y-m-d', $createdAtTs) : '',
                'description' => !empty($row['description']) ? $row['description'] : Str::excerpt(isset($row['content']) ? $row['content'] : '', 320),
                'image' => attachment()->url($imageNumber),
                'thumb' => attachment()->url($imageNumber, true),
                'url' => Url::urlMini($module, isset($row['id']) ? $row['id'] : ''),
                'bor' => $i % 2 == 0 ? ' noBor' : ''
            );
        }

        return $list;
    }
}
