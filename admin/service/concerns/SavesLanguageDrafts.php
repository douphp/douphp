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

namespace Dou\Admin\Service\Concerns;

use Dou\Admin\Service\Language\LanguageDraftService;
use Dou\Core\Service\Noop\NullLanguageDraftService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 内容服务：原生字段多语言草稿编排。
 *
 * 事务由业务方法持有；本 trait 只负责 begin/commit/abort/purge 转发。
 */
trait SavesLanguageDrafts
{
    /**
     * @param string $module
     * @param array $data
     * @param int|string $itemId
     * @param int $adminId
     * @return array|null
     */
    protected function languageDraftBegin($module, array $data, $itemId, $adminId = 0)
    {
        return $this->languageDraftService()->begin($module, $data, $itemId, $adminId);
    }

    /**
     * @param array|null $plan
     * @param int|string $itemId
     * @param int $adminId
     * @return void
     */
    protected function languageDraftCommit($plan, $itemId, $adminId = 0)
    {
        if (empty($plan)) {
            return;
        }
        $this->languageDraftService()->commit($plan, $itemId, $adminId);
    }

    /**
     * @param array|null $plan
     * @return void
     */
    protected function languageDraftAbort($plan)
    {
        if (empty($plan)) {
            return;
        }
        $this->languageDraftService()->abort($plan);
    }

    /**
     * @param array|null $plan
     * @param int|string $itemId
     * @return void
     */
    protected function languageDraftPurge($plan, $itemId)
    {
        if (empty($plan)) {
            return;
        }
        $this->languageDraftService()->purge($plan, $itemId);
    }

    /**
     * 语言草稿服务：language 模块文件缺失（未安装 / 升级包剔除 / 已卸载）时回退 Null 实现，
     * 保证 begin / commit / abort / purge / buildFormState 调用面始终非空（同 NullLanguageService 思路）。
     *
     * @return LanguageDraftService|NullLanguageDraftService
     */
    protected function languageDraftService()
    {
        if (!class_exists(LanguageDraftService::class)) {
            return new NullLanguageDraftService();
        }

        return app(LanguageDraftService::class);
    }
}
