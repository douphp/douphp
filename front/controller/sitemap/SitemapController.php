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

namespace Dou\Front\Controller\Sitemap;

use Dou\Core\Foundation\Configuration\Config;
use Dou\Front\Controller\BaseController;
use Dou\Front\Service\Sitemap\SitemapService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * Sitemap 控制器
 */
class SitemapController extends BaseController
{
    /** @var SitemapService */
    private $sitemapService;

    /**
     * @param SitemapService $sitemapService
     */
    public function __construct(SitemapService $sitemapService)
    {
        $this->sitemapService = $sitemapService;
    }

    public function index()
    {
        if (!intval(Config::get('site.sitemap', ''))) {
            return $this->response('');
        }

        $xml = $this->sitemapService->buildSitemap();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return $this->response($xml, 200, array('Content-Type' => 'application/xml; charset=utf-8'));
    }
}
