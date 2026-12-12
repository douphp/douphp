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

namespace Dou\Core\Service\Upgrade;

use Dou\Core\Facade\DB;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 模块安装状态判定（模块版本账本校准共用口径）。
 *
 * 判定三条（任一成立即视为已安装）：
 *   1) 模块主表 {prefix}{module} 存在；
 *   2) 安装凭据 {module}.installed.php 声明的表中至少一张存在；
 *   3) 凭据存在但未声明任何表（纯页面模块），无从判定缺表，保留。
 *
 * 凭据位按升级时序兼容：storage/install/records（现行）→ storage/installed（2.0 过渡）
 * → data/installed（1.x）。升级补丁搬运目录之前调用本类，故三处都查；
 * 补丁链内的 ModuleLedgerReconcile 在搬运之后执行，只需查搬运后的位置。
 *
 * 兼容性：PHP 5.6 ~ 8.x，UTF-8 无 BOM，4 空格缩进。
 */
class ModuleInstallDetector
{
    /** @var string 站点根目录（结尾带 /） */
    private $rootPath;

    /**
     * @param string $rootPath 站点根目录；空串时取 ROOT_PATH 常量
     */
    public function __construct($rootPath = '')
    {
        $rootPath = (string) $rootPath;
        if ($rootPath === '') {
            $rootPath = defined('ROOT_PATH') ? ROOT_PATH : '';
        }
        $this->rootPath = rtrim(str_replace('\\', '/', $rootPath), '/') . '/';
    }

    /**
     * 模块是否已安装。
     *
     * @param string $module 模块标识
     * @return bool
     */
    public function isInstalled($module)
    {
        $module = (string) $module;
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $module)) {
            return true; // 非法 / 未知标识不参与校准，避免误删自定义模块
        }

        if (DB::tableExist($module)) {
            return true;
        }

        $record = $this->recordFile($module);
        if ($record === '') {
            return false;
        }

        $tables = $this->recordTables($record);
        if (empty($tables)) {
            return true;
        }

        foreach ($tables as $table) {
            if (DB::tableExist($table)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 过滤账本 map：仅保留已安装模块，版本值原样保留。
     *
     * @param array $map 模块标识 => 版本
     * @return array
     */
    public function filterMap(array $map)
    {
        $kept = array();
        foreach ($map as $module => $version) {
            if ($this->isInstalled((string) $module)) {
                $kept[$module] = $version;
            }
        }

        return $kept;
    }

    /**
     * 定位模块安装凭据（新位优先，兼容 2.0 过渡位与 1.x 旧位）。
     *
     * @param string $module 模块标识
     * @return string 未找到返回空串
     */
    private function recordFile($module)
    {
        foreach (array(
            $this->rootPath . 'storage/install/records/' . $module . '.installed.php',
            $this->rootPath . 'storage/installed/' . $module . '.installed.php',
            $this->rootPath . 'data/installed/' . $module . '.installed.php',
        ) as $file) {
            if (is_file($file)) {
                return $file;
            }
        }

        return '';
    }

    /**
     * 解析安装凭据声明的模块自有表（DROP TABLE 语句即表清单），返回不含前缀的表名。
     *
     * @param string $file 安装凭据文件
     * @return array
     */
    private function recordTables($file)
    {
        $installed_sql_list = '';
        include $file;

        if (is_string($installed_sql_list) && $installed_sql_list !== '') {
            $statements = @unserialize($installed_sql_list);
        } elseif (is_array($installed_sql_list)) {
            $statements = $installed_sql_list;
        } else {
            $statements = array();
        }
        if (!is_array($statements)) {
            return array();
        }

        $prefix = (string) DB::getPrefix();
        $tables = array();
        foreach ($statements as $sql) {
            // 表名可能带真实前缀（dou_）或安装包占位符（#_），统一剥成不含前缀的表名
            if (preg_match('/DROP\s+TABLE\s+(?:IF\s+EXISTS\s+)?`?([A-Za-z0-9_]+)`?/i', (string) $sql, $match)) {
                $table = $match[1];
                if (strpos($table, '#_') === 0) {
                    $table = substr($table, 2);
                } elseif ($prefix !== '' && strpos($table, $prefix) === 0) {
                    $table = substr($table, strlen($prefix));
                }
                $tables[] = $table;
            }
        }

        return array_values(array_unique($tables));
    }
}
