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

namespace Dou\Core\Infra\Database;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 在执行备份 SQL 前核对向量能力和同名表覆盖风险。
 */
class DbDumpRestoreCheck
{
    /** @var string */
    const VECTOR_MARKER = '-- DouPHP VECTOR TABLE: ';

    /**
     * 检查完整的 SQL 分卷清单，任何分卷未通过都不能开始还原。
     *
     * @param array $files 按还原顺序排列的 SQL 文件绝对路径
     * @param callable $query 当前还原连接的查询方法
     * @param bool $protectExisting 是否拦截用普通表结构覆盖同名向量表
     * @return bool 是否含向量表
     * @throws \RuntimeException 分卷读取失败或目标库不兼容
     */
    public static function inspect(array $files, $query, $protectExisting = false)
    {
        $vectorTables = array();
        $plainTables = array();
        foreach ($files as $file) {
            self::inspectFile($file, $vectorTables, $plainTables);
        }

        if ($vectorTables) {
            self::requireVectorSupport($query);
        }
        if ($protectExisting && $plainTables) {
            self::protectVectorTables($plainTables, $query);
        }

        return !empty($vectorTables);
    }

    /**
     * 为独立救援脚本提供同一份预检逻辑，救援时可在站点引导损坏的情况下运行。
     *
     * @return string 不含命名空间及 PHP 开始标签的类源码
     */
    public static function standaloneSource()
    {
        $class = new \ReflectionClass(__CLASS__);
        $lines = file($class->getFileName());
        if ($lines === false) {
            throw new \RuntimeException('无法生成数据库还原预检代码。');
        }

        return implode('', array_slice($lines, $class->getStartLine() - 1, $class->getEndLine() - $class->getStartLine() + 1));
    }

    /**
     * 逐行扫描 DouPHP 生成的表定义，兼容未写向量标记的旧备份。
     *
     * @param string $file SQL 文件路径
     * @param array $vectorTables 记录备份中的向量表
     * @param array $plainTables 记录备份中的普通表
     * @return void
     */
    private static function inspectFile($file, array &$vectorTables, array &$plainTables)
    {
        $handle = @fopen($file, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('无法读取数据库分卷：' . basename($file));
        }

        $table = '';
        $ddl = '';
        try {
            while (($line = fgets($handle)) !== false) {
                if ($table === '') {
                    if (strpos($line, self::VECTOR_MARKER) === 0) {
                        $vectorTables[trim(substr($line, strlen(self::VECTOR_MARKER)))] = true;
                    }
                    if (!preg_match('/^\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([a-z0-9_]+)`?\s*\(/i', $line, $match)) {
                        continue;
                    }
                    $table = $match[1];
                }

                $ddl .= $line;
                if (substr(rtrim($line), -1) === ';') {
                    self::recordTable($table, $ddl, $vectorTables, $plainTables);
                    $table = '';
                    $ddl = '';
                }
            }
            if (!feof($handle)) {
                throw new \RuntimeException('读取数据库分卷失败：' . basename($file));
            }
            if ($table !== '') {
                self::recordTable($table, $ddl, $vectorTables, $plainTables);
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * 识别列类型和向量索引，忽略字段默认值及注释里的文字。
     *
     * @param string $table 备份中的完整表名
     * @param string $ddl 建表语句
     * @param array $vectorTables 记录备份中的向量表
     * @param array $plainTables 记录备份中的普通表
     * @return void
     */
    private static function recordTable($table, $ddl, array &$vectorTables, array &$plainTables)
    {
        $quotedStrings = <<<'REGEX'
~'(?:[^'\\]|\\.|'')*'|"(?:[^"\\]|\\.|"")*"~s
REGEX;
        $ddl = preg_replace($quotedStrings, "''", $ddl);
        if ($ddl === null) {
            throw new \RuntimeException('无法检查备份表结构：' . $table);
        }
        // AliSQL 的向量列类型形如 `/*!99999 vector(1024) */ varbinary(4096)`：
        // 列名与 VECTOR 关键字之间隔着版本注释，必须允许该前缀才能识别为向量表。
        if (preg_match('/[(,]\s*(?:(?:`(?:[^`]|``)+`|[a-z0-9_]+)\s+(?:\/\*!\s*\d+\s+)?VECTOR\s*\(\s*\d+\s*\)|VECTOR\s+(?:INDEX|KEY)\b)/i', $ddl)) {
            $vectorTables[$table] = true;
        } else {
            $plainTables[$table] = true;
        }
    }

    /**
     * 确认目标库支持向量转换且恢复连接使用正确的隔离级别。
     *
     * 兼容阿里云 RDS（AliSQL）与内置 VECTOR 类型及转换函数的标准 MySQL：
     * vidx_disabled 是阿里云专有开关，标准 MySQL 查询为空时按标准向量环境继续校验。
     *
     * @param callable $query 当前还原连接的查询方法
     * @return void
     * @throws \RuntimeException 目标库不支持向量或隔离级别不满足时抛出
     */
    public static function requireVectorSupport($query)
    {
        $rows = self::queryRows($query, "SHOW GLOBAL VARIABLES LIKE 'vidx_disabled'");
        if ($rows === false) {
            throw new \RuntimeException('无法检查目标数据库的向量支持状态。');
        }
        if (!empty($rows[0]) && (!isset($rows[0]['Value']) || strtoupper((string) $rows[0]['Value']) !== 'OFF')) {
            throw new \RuntimeException('备份包含向量表。请在支持向量的阿里云 RDS MySQL 实例上开启向量存储后恢复。');
        }

        if (self::probeVectorFunctions($query) === '') {
            throw new \RuntimeException('备份包含向量表。目标数据库需支持 VECTOR 类型及 STRING_TO_VECTOR / VECTOR_TO_STRING 等向量转换函数。');
        }

        $rows = self::queryRows($query, 'SELECT @@SESSION.transaction_isolation AS isolation_level');
        if (empty($rows[0]['isolation_level']) || strtoupper((string) $rows[0]['isolation_level']) !== 'READ-COMMITTED') {
            throw new \RuntimeException('恢复向量表要求当前数据库会话使用 READ COMMITTED 隔离级别。');
        }
    }

    /**
     * 探测目标库可用的向量文本转换函数。
     *
     * 标准 MySQL、阿里云 RDS 与主流云厂商内核都提供标准命名，仅早期只实现 VEC_* 的内核走回退。
     *
     * @param callable $query 当前还原连接的查询方法
     * @return string 命中的函数族（standard / alias / alisql），都不支持时为空串
     */
    private static function probeVectorFunctions($query)
    {
        $probes = array(
            'standard' => "SELECT VECTOR_TO_STRING(STRING_TO_VECTOR('[1.5,2.5]')) AS vector_value",
            'alias' => "SELECT FROM_VECTOR(TO_VECTOR('[1.5,2.5]')) AS vector_value",
            'alisql' => "SELECT VEC_TOTEXT(VEC_FROMTEXT('[1.5,2.5]')) AS vector_value",
        );
        foreach ($probes as $dialect => $sql) {
            $rows = self::queryRows($query, $sql);
            if (is_array($rows) && !empty($rows[0]['vector_value'])) {
                return $dialect;
            }
        }

        return '';
    }

    /**
     * 判断列是否为向量列（兼容 AliSQL 的版本注释形式）。
     *
     * AliSQL 的向量列在元数据中以「版本注释 + varbinary 兜底」呈现，DATA_TYPE 会回落为
     * varbinary，真实类型要从 COLUMN_TYPE 的 vector(N) 中识别（与 SchemaSync 判定一致）。
     *
     * @param array $column 列信息（含 data_type / column_type）
     * @return bool
     */
    private static function isVectorColumn(array $column)
    {
        if (isset($column['data_type']) && strtolower((string) $column['data_type']) === 'vector') {
            return true;
        }

        return isset($column['column_type']) && preg_match('/\bvector\s*\(\s*\d+\s*\)/i', (string) $column['column_type']) === 1;
    }

    /**
     * 拦截会以普通结构重建当前向量表的手工备份。
     *
     * @param array $plainTables 备份中的普通表名集合
     * @param callable $query 当前还原连接的查询方法
     * @return void
     */
    private static function protectVectorTables(array $plainTables, $query)
    {
        $rows = self::queryRows($query, 'SELECT DISTINCT TABLE_NAME AS table_name, DATA_TYPE AS data_type, COLUMN_TYPE AS column_type,'
            . ' @@lower_case_table_names AS name_case'
            . ' FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND BINARY TABLE_SCHEMA = BINARY DATABASE()'
            . " AND (LOWER(DATA_TYPE) = 'vector' OR COLUMN_TYPE LIKE '%vector(%')");
        if ($rows === false) {
            throw new \RuntimeException('无法检查目标数据库的向量表，已停止恢复。');
        }
        $lowercaseTables = array_change_key_case($plainTables, CASE_LOWER);
        foreach ($rows as $row) {
            if (!self::isVectorColumn($row)) {
                continue;
            }
            $name = $row['table_name'];
            $willReplace = (int) $row['name_case'] === 0 ? isset($plainTables[$name]) : isset($lowercaseTables[strtolower($name)]);
            if ($willReplace) {
                throw new \RuntimeException('备份会覆盖目标库的向量表 ' . $name . '。请从源库导出不包含该表的备份后再恢复。');
            }
        }
    }

    /**
     * 取查询结果并释放结果集。
     *
     * @param callable $query 当前还原连接的查询方法
     * @param string $sql 预检 SQL
     * @return array|false 查询结果行，失败返回 false
     */
    private static function queryRows($query, $sql)
    {
        $result = call_user_func($query, $sql);
        if (is_array($result)) {
            return $result;
        }
        if (!$result instanceof \mysqli_result) {
            return false;
        }

        $rows = array();
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $result->free();

        return $rows;
    }
}
