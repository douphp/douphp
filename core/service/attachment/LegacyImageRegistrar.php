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

use Dou\Core\Facade\DB;
use Dou\Core\Filesystem\PathNormalizer;
use Dou\Core\Support\Str;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 将模块主图的旧路径登记到文件库。
 */
class LegacyImageRegistrar
{
    /**
     * 按内容主键分批登记，已登记同一主图时只补齐引用。
     *
     * @param string $module 模块表名及附件归属标识
     * @return void
     */
    public static function register($module)
    {
        $table = DB::tableName($module);
        $fileTable = DB::tableName('file');
        $moduleValue = "'" . DB::escapeString($module) . "'";
        $timeColumn = $module !== 'fragment' && DB::fieldExist($module, 'add_time') ? '`add_time`' : '0 AS `add_time`';
        $lastId = null;

        do {
            $query = self::query("SELECT `id`, `image`, " . $timeColumn . " FROM " . $table
                . " WHERE `image` <> '' AND `image` NOT LIKE '%.file'"
                . ($lastId === null ? '' : ' AND `id` > ' . $lastId) . ' ORDER BY `id` LIMIT 200', $module);
            $rows = array();
            while ($row = DB::fetchAssoc($query)) {
                $lastId = (int) $row['id'];
                $rows[$lastId] = $row;
            }
            if ($rows) {
                self::registerBatch($module, $table, $fileTable, $moduleValue, $rows);
            }
        } while (count($rows) === 200);
    }

    /**
     * 提交一批主图登记与引用更新。
     *
     * @param string $module 模块标识
     * @param string $table 模块表名
     * @param string $fileTable 文件库表名
     * @param string $moduleValue 已转义的模块标识
     * @param array $rows 内容主键对应的旧主图记录
     * @return void
     */
    private static function registerBatch($module, $table, $fileTable, $moduleValue, array $rows)
    {
        // item_id 是字符列，使用字符字面量使组合索引可用。
        $query = self::query("SELECT `item_id`, `number`, `file` FROM " . $fileTable
            . " WHERE `module` = " . $moduleValue . " AND `type` = 'main'"
            . " AND `item_id` IN ('" . implode("','", array_keys($rows)) . "') ORDER BY `id`", $module);
        $numbers = array();
        while ($file = DB::fetchAssoc($query)) {
            $id = $file['item_id'];
            if (!isset($numbers[$id]) && isset($rows[$id]) && $file['file'] === $rows[$id]['image']
                && substr($file['number'], -5) === '.file') {
                $numbers[$id] = $file['number'];
            }
        }

        $pending = array_diff_key($rows, $numbers);
        if ($pending) {
            $newNumbers = self::allocateNumbers($module, $fileTable, $pending);
            $values = array();
            foreach ($pending as $id => $row) {
                $path = $row['image'];
                $thumbSize = 0;
                if ($module === 'product') {
                    $parts = explode('.', $path);
                    $thumbSize = isset($parts[1]) ? self::fileSize($parts[0] . '_thumb.' . $parts[1]) : 0;
                }
                $time = $module === 'fragment' ? time() : (int) $row['add_time'];
                $datetime = $time > 0 ? 'FROM_UNIXTIME(' . $time . ')' : 'NULL';
                $values[] = "('" . $newNumbers[$id] . "', '" . DB::escapeString($path) . "', " . $moduleValue
                    . ", '" . $id . "', 'main', " . self::fileSize($path) . ', ' . $thumbSize
                    . ', ' . $datetime . ', ' . $datetime . ')';
            }
            // 先登记再更新主表。若后一步中断，重试会按相同路径复用已登记记录。
            self::query('INSERT INTO ' . $fileTable
                . ' (`number`, `file`, `module`, `item_id`, `type`, `size`, `thumb_size`, `last_used_at`, `created_at`) VALUES '
                . implode(', ', $values), $module);
            $numbers += $newNumbers;
        }

        $cases = array();
        foreach ($rows as $id => $row) {
            // 保留扫描之后被其他请求更新的图片。
            $cases[] = 'WHEN `id` = ' . $id . " AND BINARY `image` = '" . DB::escapeString($row['image'])
                . "' THEN '" . DB::escapeString($numbers[$id]) . "'";
        }
        self::query('UPDATE ' . $table . ' SET `image` = CASE ' . implode(' ', $cases)
            . ' ELSE `image` END WHERE `id` IN (' . implode(',', array_keys($rows)) . ')', $module);
    }

    /**
     * 按批生成、查重并替换冲突的文件编号。
     *
     * @param string $module 模块标识
     * @param string $fileTable 文件库表名
     * @param array $pending 待分配编号的内容记录
     * @return array 内容主键对应的文件编号
     */
    private static function allocateNumbers($module, $fileTable, array $pending)
    {
        $numbers = array();
        $used = array();
        while ($pending) {
            $batch = array();
            foreach (array_keys($pending) as $id) {
                do {
                    $number = Str::randomByType('letter', 7, '', '123456789') . '.file';
                } while (isset($used[$number]));
                $used[$number] = true;
                $batch[$number] = $id;
            }
            $query = self::query('SELECT `number` FROM ' . $fileTable . " WHERE `number` IN ('"
                . implode("','", array_keys($batch)) . "')", $module);
            while ($row = DB::fetchAssoc($query)) {
                unset($batch[strtolower($row['number'])]);
            }
            foreach ($batch as $number => $id) {
                $numbers[$id] = $number;
                unset($pending[$id]);
            }
        }
        return $numbers;
    }

    /**
     * 获取已有站内文件的大小。
     *
     * @param string $path 旧图片路径
     * @return int 文件字节数，缺失时为零
     */
    private static function fileSize($path)
    {
        try {
            $absolute = PathNormalizer::absoluteFromSiteRoot($path);
            clearstatcache(true, $absolute);
            return (int) @filesize($absolute);
        } catch (\InvalidArgumentException $e) {
            return 0;
        }
    }

    /**
     * 执行迁移 SQL，失败时保留 MySQL 原因。
     *
     * @param string $sql SQL 语句
     * @param string $module 模块标识
     * @return mixed 数据库查询结果
     */
    private static function query($sql, $module)
    {
        $result = DB::query($sql);
        if ($result === false) {
            throw new \RuntimeException($module . ' 主图登记失败（' . DB::getLastError() . '）。');
        }
        return $result;
    }
}
