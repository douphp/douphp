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

namespace Dou\Install\Service;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 写入 storage/state/install.lock，完成安装收尾。
 *
 * 模块账本（config/module.php）已在安装阶段从 install/data/module.php 复制，此处只写安装锁。
 */
class FinishService
{
    /** @var InstallLockService */
    private $lockService;

    /**
     * @param InstallLockService $lockService
     */
    public function __construct(InstallLockService $lockService)
    {
        $this->lockService = $lockService;
    }

    /**
     * 写入安装锁，完成安装收尾。
     *
     * @return void
     */
    public function finalize()
    {
        $this->lockService->lock();

        // 埋点：站点首次安装完成后上报安装记录（匿名基础遥测，落库 site / site_event）。
        // 安装器上下文无 app() 容器助手，直接 new；版本取自 install 阶段暂存的 $_SESSION
        // （finish 为独立 HTTP 请求且未绑定 DB）。SiteReportService 内部对开关与异常全兜底，
        // 此处再包一层 try/catch，绝不阻断安装收尾。
        try {
            $version = isset($_SESSION['douphp_version']) ? (string) $_SESSION['douphp_version'] : '';
            $reporter = new \Dou\Core\Service\Cloud\SiteReportService();
            $reporter->reportSystem('install', $version);
        } catch (\Exception $e) {
            // 上报失败静默忽略。
        } catch (\Throwable $e) {
            // PHP 7+ 的 \Error（如类加载失败）同样静默忽略。
        }
    }
}
