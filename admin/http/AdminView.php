<?php

/**
 * DouPHP®
 * ------------------------------------------------------------------------------------
 * Copyright (c) 2013-2026 漳州豆壳网络科技有限公司 (DouCo® Co.,Ltd.)
 *
 * 本软件基于 MIT 协议开源发布，完整协议文本见项目根目录 LICENSE 文件。
 * 网站地址：http://www.douphp.com
 * ------------------------------------------------------------------------------------
 * Author: DouCo Co.,Ltd.
 * Release Date: 2026-09-08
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
