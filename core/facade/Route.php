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
use Dou\Core\Web\Routing\DelegatingRouter;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * Route 入站静态门面：底层为 {@see DelegatingRouter} 容器单例。
 *
 * 承担**入站**路由职责：
 *   - 注入三端具体 Router 作为 delegate（`Route::setDelegate(...)`）
 *   - 触发分发（`Route::dispatch()`）
 *   - 查询当前路由状态（`Route::current()`）
 *
 * 出站 URL 生成由 {@see Url} 门面与 helper `route()` 承担，本门面不提供。
 *
 * @method static DelegatingRouter setDelegate(object $delegate)
 * @method static mixed dispatch()
 * @method static array current()
 */
class Route extends StaticFacade
{
    /**
     * 容器中以 DelegatingRouter FQCN 为 key 注册。
     *
     * @return string
     */
    protected static function getAccessor()
    {
        return DelegatingRouter::class;
    }
}
