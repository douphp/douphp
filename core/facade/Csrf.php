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

use Dou\Core\Foundation\Csrf\CsrfManager;
use Dou\Core\Foundation\Facade\StaticFacade;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * Csrf 静态门面：底层为 {@see CsrfManager} 容器单例。
 *
 * 与 helper `csrf()` 等价。
 *
 * @method static string generate(string $id)
 * @method static mixed token(string $id = 'static_admin')
 * @method static bool verify(string $token, string $id = 'static_admin')
 * @method static bool isOneTime(string $id)
 */
class Csrf extends StaticFacade
{
    /**
     * 容器中以 CsrfManager FQCN 为 key 注册。
     *
     * @return string
     */
    protected static function getAccessor()
    {
        return CsrfManager::class;
    }
}
