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

namespace Dou\Admin\Model\Module;

use Dou\Core\Facade\DB;
use Dou\Core\Orm\Model;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台模块扩展数据访问（扩展包对应逻辑表名上的行数统计等）。
 *
 * 说明：本类不对应单一业务主表；$table 仅占位以满足 BaseModel 约定，勿使用继承的 insert/update。
 */
class Module extends Model
{
    /**
     * 占位主表（勿用于业务 CRUD；勿改为真实业务表名以免误用继承方法）。
     *
     * @var string
     */
    protected $table = 'dou_module_guard_unused';

    /**
     * 若逻辑表存在则返回其行数，否则返回 0。
     *
     * @param string $extendId 已通过调用方格式校验的扩展标识（逻辑表名）。
     * @return int
     */
    public static function countRowsIfTableExists($extendId)
    {
        if ($extendId === '') {
            return 0;
        }

        if (!DB::tableExist($extendId)) {
            return 0;
        }

        $row = DB::table($extendId)->field('COUNT(*) AS dou_row_cnt')->find();
        if (!$row || !isset($row['dou_row_cnt'])) {
            return 0;
        }

        return (int) $row['dou_row_cnt'];
    }

    /**
     * 当前库全部表名（不含表前缀）。
     *
     * @return array
     */
    public static function listTableNames()
    {
        $prefix = (string) DB::getPrefix();
        $result = DB::query('SHOW TABLES');

        $tables = array();
        while ($row = DB::fetchRow($result)) {
            $name = (string) $row[0];
            if ($prefix !== '' && strpos($name, $prefix) === 0) {
                $name = substr($name, strlen($prefix));
            }
            if ($name !== '') {
                $tables[] = $name;
            }
        }

        return $tables;
    }

    /**
     * 统计多个逻辑表的数据总量（不存在的表跳过），单条 SQL 完成。
     *
     * @param array $tables 不含表前缀的表名列表
     * @return int
     */
    public static function countRowsByTables($tables)
    {
        $selects = array();
        foreach ((array) $tables as $table) {
            $table = (string) $table;
            if ($table === '' || !DB::tableExist($table)) {
                continue;
            }
            $selects[] = '(SELECT COUNT(*) FROM ' . DB::tableName($table) . ')';
        }

        if (empty($selects)) {
            return 0;
        }

        $row = DB::fetchAssoc(DB::query('SELECT ' . implode(' + ', $selects) . ' AS dou_row_cnt'));
        if (!$row || !isset($row['dou_row_cnt'])) {
            return 0;
        }

        return (int) $row['dou_row_cnt'];
    }
}
