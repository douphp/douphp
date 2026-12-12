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

namespace Dou\Admin\Model\Product;

use Dou\Admin\Model\Concerns\PurgesRelatedOnDelete;
use Dou\Core\Model\Concerns\HasCategoryTree;
use Dou\Core\Orm\Model;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台商品分类数据模型（与 CategoryController 对应）
 */
class ProductCategory extends Model
{
    use HasCategoryTree;
    use PurgesRelatedOnDelete;

    /**
     * 对应的数据表名。
     *
     * @var string
     */
    protected $table = 'product_category';

    /**
     * 对应数据表主键字段名。
     *
     * @var string
     */
    protected $primary = 'id';

    /**
     * 分类下的业务记录表（通过 category_id 关联）。
     *
     * @var string
     */
    protected $recordsTable = 'product';

    /**
     * 允许批量写入的数据表字段白名单（持久化层）。
     *
     * 说明：
     * - 此处仅声明 product_category 表真实字段，供 Model::fill() 过滤入库数据使用。
     * - 不承担请求参数校验职责；表单校验规则请见 Product\CategoryFormRequest::rules()。
     *
     * @var array
     */
    protected $fillable = array(
        'name',
        'slug',
        'parent_id',
        'icon',
        'keywords',
        'description',
        'sync_to_nav',
        'sort',
    );
}
