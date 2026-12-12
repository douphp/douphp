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

namespace Dou\Admin\Http;

use Dou\Admin\Service\Workspace\UpdateBadgeBuilder;
use Dou\Admin\Service\Workspace\WorkspaceBuilder;
use Dou\Core\Web\Template\DouView;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台视图开始渲染时装配工作台数据。
 */
class AdminView extends DouView
{
    /** @var bool */
    private $workspaceReady = false;

    /**
     * 在顶层模板作用域中装配工作台数据并渲染后台视图。
     *
     * @param string $template 模板路径
     * @return string 渲染结果
     */
    public function fetch($template)
    {
        if (!$this->workspaceReady && auth('admin')->check()) {
            $request = request();
            $this->assign('workspace', app(WorkspaceBuilder::class)->build(
                (string) $request->routeModule(), (string) $request->route('id', ''), (string) $request->route('slug', '')
            ));
            $this->assign('unum', app(UpdateBadgeBuilder::class)->build());
            $this->workspaceReady = true;
        }

        return parent::fetch($template);
    }
}
