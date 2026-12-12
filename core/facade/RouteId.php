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

namespace Dou\Core\Facade;

use Dou\Core\Foundation\Facade\StaticFacade;
use Dou\Core\Web\Routing\RouteIdValidator;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * RouteId 静态门面：底层为 {@see RouteIdValidator} 容器单例，用于控制器入口校验路由 ID 合法性。
 *
 * 用法：
 *   use Dou\Core\Facade\RouteId;
 *   $catId = RouteId::category('article_category', $catIdRaw, $slug);
 *   $id    = RouteId::column('article', $id, $categorySlug, $slug);
 *   $id    = RouteId::single('team', $id);
 *   $id    = RouteId::page($id, $slug);
 *
 * 返回值约定：-1 非法或未命中；0 分类列表（仅 *_category 且 id=0/无参数）；>0 合法内容 ID。
 *
 * @method static int category(string $module, string $categoryId = '', string $slug = '', string $year = '', string $month = '')
 * @method static int column(string $module, string $id = '', string $categorySlug = '', string $slug = '', string $year = '', string $month = '')
 * @method static int single(string $module, string $id = '')
 * @method static int page(string $id = '', string $slug = '')
 */
class RouteId extends StaticFacade
{
    /**
     * 容器中以 RouteIdValidator FQCN 为 key 注册。
     *
     * @return string
     */
    protected static function getAccessor()
    {
        return RouteIdValidator::class;
    }
}
