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

namespace Dou\Core\Service\Attachment;

use Dou\Core\Filesystem\PathNormalizer;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Support\Check;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 多语言图片目录换算：语言包作为 images/ 下一级命名空间。
 *
 * 约定：
 *   images/article/        → images/en_us/article/
 *   images/article/icon/   → images/en_us/article/icon/
 *
 * 空值 / 非法包 / 站点默认语言一律返回空串，保持主语言目录与旧行为不变。
 */
class LanguagePath
{
    /**
     * 规范化语言包：仅接受合法且非默认语言的包名。
     *
     * @param mixed $pack
     * @return string
     */
    public static function normalize($pack)
    {
        $pack = (string) $pack;
        if ($pack === '' || !Check::languagePack($pack)) {
            return '';
        }

        $default = (string) Config::get('site.language.default', '');

        return $default !== '' && $pack === $default ? '' : $pack;
    }

    /**
     * 把站点相对的磁盘根换算为语言目录。
     *
     * @param string $root
     * @param mixed $pack
     * @return string
     */
    public static function root($root, $pack)
    {
        $pack = self::normalize($pack);
        $root = PathNormalizer::normalizeRoot($root);
        if ($pack === '' || $root === '') {
            return $root;
        }

        $prefix = 'images/';
        if (strpos($root, $prefix) === 0) {
            return PathNormalizer::normalizeRoot($prefix . $pack . '/' . substr($root, strlen($prefix)));
        }

        return PathNormalizer::normalizeRoot($pack . '/' . $root);
    }
}
