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

namespace Dou\Admin\Controller\SiteHome;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Model\Show\Show;
use Dou\Admin\Service\SiteHome\SiteHomeService;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

class SiteHomeController extends BaseController
{
    /** @var SiteHomeService */
    private $siteHomeService;

    /**
     * @param SiteHomeService $siteHomeService
     */
    public function __construct(SiteHomeService $siteHomeService)
    {
        $this->siteHomeService = $siteHomeService;
    }

    /**
     * @return Response
     */
    public function index()
    {
        $type = $this->siteHomeService->getShowListType(SYSTEM_SIGN);

        $dataList = data()->query('index');

        return $this->view('site_home.htm', [
            'ur_here' => lang('site_home'),
            'page_actions' => array(
                array('href' => route('admin.data.create', ['group' => 'index']), 'text' => lang('data_create'), 'style' => ''),
            ),
            'page_cue' => '<p>' . lang('show_cue') . ' <i class="bi-chevron-right"></i></p>',
            'site_logo' => $this->siteHomeService->buildSiteLogoUrl(SYSTEM_SIGN),
            'show_list' => Show::showList($type),
            'rec' => 'default',
            'data_list' => $dataList,
        ]);
    }
}
