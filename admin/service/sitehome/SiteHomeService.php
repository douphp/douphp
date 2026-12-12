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

namespace Dou\Admin\Service\SiteHome;

use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\BaseService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 站点首页可视化（route=sitehome）
 */
class SiteHomeService extends BaseService
{
    /**
     * @param string $systemSign
     * @return string
     */
    public function buildSiteLogoUrl($systemSign)
    {
        if ($systemSign === 'api') {
            return ROOT_URL . MINIPROGRAM_DIR . '/' . Config::get('site.miniprogram_code', '') . '/images/' . Config::get('site.site_logo', '');
        }

        return ROOT_URL . 'theme/' . Config::get('site.site_theme', '') . '/images/' . Config::get('site.site_logo', '');
    }

    /**
     * @param string $systemSign
     * @return string
     */
    public function getShowListType($systemSign)
    {
        return $systemSign === 'api' ? 'miniprogram' : 'pc';
    }
}
