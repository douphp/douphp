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
use Dou\Core\Support\FileHelper;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 升级前置检查（双端统一，基本盘）。
 *
 * 检查项（只做可验证的基础项，不做无上限检查）：
 *   1. 目录权限全量写测：站点根 + 关键目录（含 storage 各子目录；临时文件探测，Windows 友好）；
 *   2. PHP 硬性下限（≥5.6.0）与必需扩展（zip/mysqli；openssl 缺失降级为警告）；
 *   3. PHP × MySQL 组合判定（口径同 devtools/mysql-compat-check：blocked 拒绝、limited 警告）；
 *   4. 磁盘余量友情提示（尽力而为：disk_free_space 对虚拟主机是服务器分区而非账号配额、数值不可信，
 *      仅在可用空间可能不足时输出一行，绝不阻断；真正的护栏是升级各写点的「写入失败即中止并清理」）。
 *
 * 结果：blocked/必需项缺失 → errors（调用方 fail-loud）；limited/提示 → warnings/notices（进日志不阻断）。
 */
class PreflightService
{
    /** @var string 模块升级 apply 的诊断文件 */
    const APPLY_RECORD = 'storage/state/cloud_apply.json';

    /**
     * 执行前置检查。
     *
     * @param string $rootPath 站点根目录（结尾带 /）
     * @param array $aliasDirs 可选：自定义后台/接口/小程序目录名（不存在自动跳过）
     * @param bool $moduleUpdate 是否检查模块升级体积和中断记录
     * @return array array('ok' => bool, 'errors' => string[], 'warnings' => string[], 'notices' => string[])
     */
    public function check($rootPath, array $aliasDirs = array(), $moduleUpdate = false)
    {
        $errors = array();
        $warnings = array();
        $notices = array();

        // 1) 目录权限全量写测
        $bad = $this->unwriteableDirs($rootPath, $aliasDirs);
        if ($bad !== array()) {
            $errors[] = '以下目录没有写入权限：' . implode('、', $bad)
                . '。升级会全量覆盖站点文件，请将站点根目录及其全部子目录设置为可写后重试。';
        }

        // 2) PHP 硬性下限与必需扩展
        if (version_compare(PHP_VERSION, '5.6.0', '<')) {
            $errors[] = '当前 PHP ' . PHP_VERSION . ' 低于最低要求 5.6.0';
        }
        if (!class_exists('ZipArchive')) {
            $errors[] = '缺少 PHP zip 扩展（ZipArchive），无法解压升级包';
        }
        if (!function_exists('mysqli_connect')) {
            $errors[] = '缺少 PHP mysqli 扩展';
        }
        if (!extension_loaded('openssl')) {
            $warnings[] = '未启用 PHP openssl 扩展：HTTPS 下载与签名校验类能力可能不可用';
        }

        // 3) PHP × MySQL 组合判定
        if (class_exists('Dou\\Core\\Service\\Upgrade\\EnvCompatService')) {
            $env = new EnvCompatService();
            $verdict = $env->evaluate();
            if ($verdict['status'] === 'blocked') {
                foreach ($verdict['reasons'] as $reason) {
                    $errors[] = $reason;
                }
            } elseif ($verdict['status'] === 'limited') {
                foreach ($verdict['reasons'] as $reason) {
                    $warnings[] = $reason;
                }
            }
        }

        // 4) 磁盘余量友情提示（仅可用空间可能不足时输出；不阻断）
        $tableStatus = $moduleUpdate ? DB::fnQuery('SHOW TABLE STATUS') : null;
        $diskHint = $this->diskHint($rootPath, $tableStatus);
        if ($diskHint !== '') {
            $notices[] = $diskHint;
        }
        if ($moduleUpdate) {
            $tableHint = $this->largeTableHint((array) $tableStatus);
            if ($tableHint !== '') {
                $warnings[] = $tableHint;
            }
            $recordPath = rtrim($rootPath, '/\\') . '/' . self::APPLY_RECORD;
            $record = is_file($recordPath) ? json_decode((string) @file_get_contents($recordPath), true) : null;
            if (is_array($record) && isset($record['started_at'], $record['cloud_id'], $record['install_id'])
                && is_int($record['started_at']) && is_string($record['cloud_id'])
                && preg_match('/^[a-zA-Z0-9_-]+$/', $record['cloud_id'])
                && is_string($record['install_id']) && $record['install_id'] !== ''
                && $record['started_at'] >= time() - 14400 && $record['started_at'] <= time()) {
                $warnings[] = '上次模块 ' . $record['cloud_id'] . ' 的升级可能中断，请先核对模块状态和升级还原点。';
            }
        }

        return array(
            'ok' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'notices' => $notices,
        );
    }

    /**
     * 全量关键目录写测：返回不可写目录清单（不存在的目录跳过）。
     *
     * 判定不以 is_writable 为准：Windows 上站点根常被判为不可写，但 PHP 实际可以创建文件，
     * 统一用 {@see FileHelper::permission()}（临时文件探测）。
     *
     * @param string $rootPath
     * @param array $aliasDirs
     * @return string[] 不可写目录的相对名（'' 显示为「站点根目录」）
     */
    public function unwriteableDirs($rootPath, array $aliasDirs = array())
    {
        $rootPath = rtrim(str_replace(array('\\', '/'), array('/', '/'), (string) $rootPath), '/') . '/';

        $names = array(
            '', 'core', 'admin', 'api', 'front', 'plugin', 'theme', 'languages',
            'images', 'miniprogram', 'storage', 'config',
            'storage/cache', 'storage/log', 'storage/state', 'storage/install',
            'storage/install/session', 'storage/install/package', 'storage/backup', 'storage/snapshot',
        );
        foreach ($aliasDirs as $alias) {
            $alias = trim((string) $alias, '/');
            if ($alias !== '' && !in_array($alias, $names, true)) {
                $names[] = $alias;
            }
        }

        $failed = array();
        foreach ($names as $name) {
            $dir = $name === '' ? $rootPath : $rootPath . $name . '/';
            if (!file_exists($dir)) {
                continue;
            }
            if (FileHelper::permission($dir) !== 'write') {
                $failed[] = $name === '' ? '站点根目录' : $name;
            }
        }

        return array_values(array_unique($failed));
    }

    /**
     * 磁盘余量友情提示：仅当可用空间可能不足时返回一行文本，其余情况返回空串。
     *
     * 估算 = 代码目录体积 + 数据库体积 + 20% 余量；disk_free_space 不可用
     * （虚拟主机常见）或空间充足时静默跳过（省去体积统计开销）。
     * 该提示仅供参考，绝不阻断升级：真正的护栏是升级各写点的「写入失败即中止并清理」。
     *
     * @param string $rootPath
     * @param array|null $tableStatus 已读取的数据库表体积，未读取时传 null
     * @return string 空间可能不足时的友情提示；空间充足或无法检测时为空串
     */
    private function diskHint($rootPath, $tableStatus)
    {
        $rootPath = rtrim(str_replace('\\', '/', (string) $rootPath), '/') . '/';

        $free = false;
        if (function_exists('disk_free_space')) {
            $free = @disk_free_space($rootPath);
        }
        if ($free === false || (int) $free <= 0) {
            // 无法检测：静默跳过
            return '';
        }
        $free = (int) $free;

        // 代码目录体积（排除 images/ 与 storage/ 动态目录，它们是体积大头且不进升级快照）
        $codeBytes = 0;
        foreach (array('core', 'admin', 'api', 'front', 'plugin', 'theme', 'languages', 'miniprogram', 'config') as $dir) {
            $codeBytes += $this->dirSize($rootPath . $dir);
        }

        // 数据库体积（Data_length + Index_length）
        $dbBytes = 0;
        $rows = $tableStatus === null ? DB::fnQuery('SHOW TABLE STATUS') : $tableStatus;
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $dbBytes += isset($row['Data_length']) ? (int) $row['Data_length'] : 0;
                $dbBytes += isset($row['Index_length']) ? (int) $row['Index_length'] : 0;
            }
        }

        $estimate = (int) (($codeBytes + $dbBytes) * 1.2);
        if ($free >= $estimate) {
            return '';
        }

        return '友情提示：本次升级预计占用磁盘约 ' . $this->formatBytes($estimate)
            . '（代码 ' . $this->formatBytes($codeBytes) . ' + 数据库 ' . $this->formatBytes($dbBytes) . '，含约 20% 余量）'
            . '，当前磁盘可用 ' . $this->formatBytes($free) . '，空间可能不足，建议先清理磁盘。该提示仅供参考，不会中断升级。';
    }

    /**
     * 提示大表升级可能耗时，并给出当前站点表的体积估算。
     *
     * @param array $tableStatus 数据库表状态
     * @return string 大表提示，无大表时为空串
     */
    private function largeTableHint(array $tableStatus)
    {
        $prefix = (string) DB::getPrefix();
        $sizes = array();
        foreach ($tableStatus as $row) {
            if (isset($row['Name'], $row['Data_length'], $row['Index_length']) && strpos($row['Name'], $prefix) === 0) {
                $sizes[$row['Name']] = (float) $row['Data_length'] + (float) $row['Index_length'];
            }
        }
        if (!$sizes || max($sizes) < 268435456) {
            return '';
        }

        arsort($sizes);
        $largest = array();
        foreach (array_slice($sizes, 0, 3, true) as $name => $bytes) {
            $largest[] = $name . '（' . $this->formatBytes($bytes) . '）';
        }
        return '大表升级可能耗时较久。当前站点数据库估算 ' . $this->formatBytes(array_sum($sizes))
            . '，体积最大的表为 ' . implode('、', $largest) . '。';
    }

    /**
     * 递归统计目录体积（静默容错，失败按 0 计）。
     *
     * @param string $dir
     * @return int 字节
     */
    private function dirSize($dir)
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $size = 0;
        foreach ((array) @scandir($dir) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $size += $this->dirSize($path);
            } elseif (is_file($path)) {
                $fileSize = @filesize($path);
                if ($fileSize !== false) {
                    $size += (int) $fileSize;
                }
            }
        }
        return $size;
    }

    /**
     * 字节数格式化（提示文案用）。
     *
     * @param int $bytes
     * @return string
     */
    private function formatBytes($bytes)
    {
        $bytes = (int) $bytes;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024) . ' KB';
        }
        return $bytes . ' B';
    }
}
