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

use Dou\Core\Service\Metadata\MetadataFormSaver;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 内容模块后台服务：metadata 保存计划编排。
 */
trait SavesMetadata
{
    /**
     * @param string $module
     * @param array $data
     * @param int $itemId
     * @param mixed $existingRaw
     * @param int $adminId
     * @return array|null
     */
    protected function metadataBegin($module, array $data, $itemId, $existingRaw, $adminId)
    {
        $saver = new MetadataFormSaver();

        return $saver->begin($module, $data, $itemId, $existingRaw, $adminId);
    }

    /**
     * @param array|null $plan
     * @param int $itemId
     * @param int $adminId
     * @return void
     */
    protected function metadataCommit($plan, $itemId, $adminId)
    {
        if (empty($plan)) {
            return;
        }
        $saver = new MetadataFormSaver();
        $saver->commit($plan, $itemId, $adminId);
    }

    /**
     * @param array|null $plan
     * @return void
     */
    protected function metadataAbort($plan)
    {
        if (empty($plan)) {
            return;
        }
        $saver = new MetadataFormSaver();
        $saver->abort($plan);
    }

    /**
     * @param array|null $plan
     * @param int $itemId
     * @return void
     */
    protected function metadataPurge($plan, $itemId)
    {
        if (empty($plan)) {
            return;
        }
        $saver = new MetadataFormSaver();
        $saver->purge($plan, $itemId);
    }

    /**
     * 读取模型/数组上的 metadata 原始 JSON。
     *
     * @param mixed $row
     * @return string
     */
    protected function metadataExistingRaw($row)
    {
        if (is_object($row) && method_exists($row, 'getRawAttribute')) {
            return (string) $row->getRawAttribute('metadata');
        }
        if (is_array($row)) {
            return isset($row['metadata']) ? (string) $row['metadata'] : '';
        }

        return '';
    }
}
