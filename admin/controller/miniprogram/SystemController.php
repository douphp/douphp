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

namespace Dou\Admin\Controller\Miniprogram;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Request\Miniprogram\MiniprogramSystemFormRequest;
use Dou\Admin\Service\Miniprogram\MiniprogramService;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 小程序参数（route=miniprogram/system/...）
 */
class SystemController extends BaseController
{
    /** @var MiniprogramService */
    private $miniprogramService;

    /**
     * @param MiniprogramService $miniprogramService
     */
    public function __construct(MiniprogramService $miniprogramService)
    {
        $this->miniprogramService = $miniprogramService;
    }

    /**
     * @return Response
     */
    public function index()
    {
        $data = $this->miniprogramService->buildMiniprogramSystemIndexData();

        return $this->view('miniprogram.htm', [
            'ur_here' => lang('miniprogram_system'),
            'rec' => 'system',
            'act' => 'default',
            'parameter_list' => $data['parameter_list'],
        ]);
    }

    /**
     * @param MiniprogramSystemFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function update(MiniprogramSystemFormRequest $formRequest, Request $request)
    {
        $validated = $formRequest->validated();
        $this->miniprogramService->updateMiniprogramParameters($validated);
        return redirect(route('admin.miniprogram.system'))->with('success', lang('edit_succes'));
    }
}
