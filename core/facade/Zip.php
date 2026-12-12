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

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * Zip 静态门面：底层为 {@see \Dou\Core\Support\Zip} 容器单例。
 *
 * @method static bool extract(string $zipPath, string $destinationDir, array $allowRules = array(), array $denyExtensions = array())
 * @method static array create(string $zipPath, array $paths, string $removePath)
 * @method static array|false entries(string $zipPath, array $allowRules = array(), array $denyExtensions = array())
 * @method static string|false read(string $zipPath, string $name)
 * @method static array append(string $zipPath, array $absolutePaths, string $removePath)
 * @method static array extractRange(string $zipPath, string $destinationDir, int $offset, int $limit)
 * @method static int count(string $zipPath)
 */
class Zip extends StaticFacade
{
    /**
     * 容器中以底层 Zip FQCN 为 key 注册。
     *
     * @return string
     */
    protected static function getAccessor()
    {
        return \Dou\Core\Support\Zip::class;
    }
}
