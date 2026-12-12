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

namespace Dou\Front\Model\Product;

use Dou\Core\Model\Concerns\HasCategoryTree;
use Dou\Core\Orm\Model;
use Dou\Front\Model\Concerns\HasCategoryWithItems;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台商品分类数据模型（供 Product::with('category') 关联取用 / ProductCategory::withItems() 取分类树挂内容）。
 */
class ProductCategory extends Model
{
    use HasCategoryTree;
    use HasCategoryWithItems;

    protected $table = 'product_category';

    protected $primary = 'id';

    /** @var array name 随当前语言覆写（依赖 language 预热） */
    protected $translatable = array('name');

    protected $translatableModule = 'product_category';

    /** @var array 列表/关联读取时批量预热 name 多语言值 */
    protected $prefetchers = array(
        'language' => 'name',
    );

    protected $casts = array(
        'id' => 'int',
        'parent_id' => 'int',
        'sort' => 'int',
    );
}
