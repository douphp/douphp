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
use Dou\Core\Infra\Image\Driver\GdDriver;
use Dou\Core\Infra\Image\ImageEditor;
use Dou\Core\Infra\Image\ImageManager;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * Image 静态门面：底层为 {@see ImageManager} 容器单例。
 *
 * @method static GdDriver driver()
 * @method static ImageEditor open(string $absolutePath)
 * @method static array|false info(string $absolutePath)
 * @method static bool resize(string $srcAbs, string $dstAbs, int $width, int $height, int $quality = 90)
 * @method static bool toIco(string $srcAbs, string $dstAbs, int $size = 32)
 * @method static bool thumb(string $srcAbs, string $thumbAbs, int $width, int $height, int $quality = 90)
 * @method static bool watermark(string $srcAbs, string $dstAbs, array $options, int $quality = 90)
 * @method static string buildThumbPath(string $sourceRelative, string $thumbSubdir = '')
 */
class Image extends StaticFacade
{
    /**
     * 容器中以 ImageManager FQCN 为 key 注册。
     *
     * @return string
     */
    protected static function getAccessor()
    {
        return ImageManager::class;
    }
}
