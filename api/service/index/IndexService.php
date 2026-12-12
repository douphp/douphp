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

namespace Dou\Api\Service\Index;

use Dou\Admin\Model\Page\Page as AdminPageModel;
use Dou\Api\Service\Miniprogram\MiniprogramCatalogQuery;
use Dou\Core\Service\BaseService;
use Dou\Front\Model\Product\ProductCategory;
use Dou\Front\Model\Show\Show;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台首页业务层（首页数据）
 */
class IndexService extends BaseService
{
    /** @var MiniprogramCatalogQuery */
    private $miniprogramCatalog;

    /**
     * @param MiniprogramCatalogQuery $miniprogramCatalog
     */
    public function __construct(MiniprogramCatalogQuery $miniprogramCatalog)
    {
        $this->miniprogramCatalog = $miniprogramCatalog;
    }

    /**
     * @return array
     */
    public function buildIndexData()
    {
        $data = array();

        $miniShowList = Show::showList('miniprogram');
        $data['show_list'] = is_array($miniShowList)
            ? $miniShowList
            : Show::showList('pc');

        $data['recommend_product'] = $this->miniprogramCatalog->listing('product', 'ALL', 8, 'sort DESC');
        $data['recommend_article'] = $this->miniprogramCatalog->listing('article', 'ALL', 8, 'sort DESC');
        $data['product_category'] = ProductCategory::tree();
        $data['about'] = AdminPageModel::about();

        return $data;
    }
}
