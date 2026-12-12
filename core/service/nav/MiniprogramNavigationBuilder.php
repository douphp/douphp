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

namespace Dou\Core\Service\Nav;

use Dou\Core\Facade\DB;
use Dou\Core\Facade\Url;
use Dou\Core\Service\BaseService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 小程序导航构建（Domain 服务，admin / api 共用）。
 *
 * 输出与端无关的字段（id、name、icon、module、guide、url、status、sort），
 * url 由路由层（Url::urlMini）生成；不依赖 Smarty。
 */
class MiniprogramNavigationBuilder extends BaseService
{
    /**
     */
    public function __construct()
    {
    }

    /**
     * 构建小程序导航列表。
     *
     * @param string $type 导航类型（miniprogram_top / miniprogram_tabbar 等）
     * @return array
     */
    public function build($type = 'miniprogram_top')
    {
        $navList = array();
        $rows = DB::table('nav')->where('type', $type)->order('sort ASC, id ASC')->select();
        foreach ((array) $rows as $row) {
            $navList[] = array(
                'id' => $row['id'],
                'name' => $row['name'],
                'icon' => attachment()->url($row['icon']),
                'module' => $row['module'],
                'guide' => $row['guide'],
                'url' => Url::urlMini($row['module'], $row['guide']),
                'status' => language()->dataLangFormat('nav_status_', $row['status']),
                'sort' => $row['sort'],
            );
        }

        return $navList;
    }
}
