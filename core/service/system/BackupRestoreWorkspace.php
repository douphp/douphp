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

namespace Dou\Core\Service\System;

use Dou\Core\Support\Str;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 管理跨请求 ZIP 还原的隔离工作区。
 */
class BackupRestoreWorkspace
{
    const DIRECTORY = 'tmp/backup-restore/';
    const TTL = 86400;
    const ACTIVITY = '.activity';

    /** @var string */
    private $storagePath;

    /**
     * @param string $storagePath 存储根目录
     */
    public function __construct($storagePath)
    {
        $this->storagePath = rtrim(str_replace('\\', '/', $storagePath), '/') . '/';
    }

    /**
     * 为新任务创建工作区及活动标记。
     *
     * @return string|false 工作区绝对路径，创建失败返回 false
     */
    public function create()
    {
        $parent = $this->storagePath . self::DIRECTORY;
        if (!is_dir($parent) && !@mkdir($parent, 0700, true) && !is_dir($parent)) {
            return false;
        }
        if ($this->resolve(rtrim(self::DIRECTORY, '/')) === false) {
            return false;
        }
        $directory = $parent . Str::randomHex(16) . '/';
        if (!@mkdir($directory, 0700)) {
            return false;
        }
        if (!$this->touch($directory)) {
            @rmdir($directory);
            return false;
        }
        return $directory;
    }

    /**
     * 验证会话工作区仍可续传。旧版目录没有活动标记，仅验证其路径。
     *
     * @param string $directory 会话保存的绝对路径
     * @return bool 是否可续传
     */
    public function isAvailable($directory)
    {
        $resolved = $this->resolveJob($directory);
        if ($resolved === false) {
            return false;
        }
        if (strpos($directory, $this->storagePath . self::DIRECTORY) !== 0) {
            return true;
        }
        $active = $this->lastActivity($resolved);
        return $active !== false && time() - $active < self::TTL;
    }

    /**
     * 更新新工作区的活动时间，旧版工作区无需标记。
     *
     * @param string $directory 工作区绝对路径
     * @return bool 是否已更新或无需更新
     */
    public function touch($directory)
    {
        if (strpos($directory, $this->storagePath . self::DIRECTORY) !== 0) {
            return true;
        }
        $marker = $directory . self::ACTIVITY;
        return !is_link($marker) && @touch($marker);
    }

    /**
     * 清理当前会话的工作区，兼容部署前的还原会话。
     *
     * @param mixed $directory 会话保存的路径
     * @return void
     */
    public function remove($directory)
    {
        $resolved = $this->resolveJob($directory);
        if ($resolved !== false) {
            $this->deleteTree($resolved, true);
        }
    }

    /**
     * 清理超期的已知工作区。调用方须持有临时文件清理独占锁。
     *
     * @param int $now 本次扫描时间
     * @param array $result 清理统计
     * @return void
     */
    public function purgeExpired($now, array &$result)
    {
        $parent = $this->storagePath . self::DIRECTORY;
        if ($this->resolve(rtrim(self::DIRECTORY, '/')) === false) {
            return;
        }
        $entries = @scandir($parent);
        if ($entries === false) {
            $result['failed']++;
            return;
        }
        foreach (array_diff($entries, array('.', '..')) as $entry) {
            if (!preg_match('/^[a-f0-9]{32}$/D', $entry) || ($directory = $this->resolveJob($parent . $entry . '/')) === false) {
                $result['unknown']++;
                continue;
            }
            $active = $this->lastActivity($directory);
            if ($active === false) {
                // 进程可能在创建目录后、写入标记前退出，此时只认空目录。
                if (@scandir($directory) !== array('.', '..')) {
                    $result['unknown']++;
                    continue;
                }
                $active = @filemtime($directory);
            }
            if ($active !== false && $now - $active >= self::TTL) {
                $result[$this->deleteTree($directory, true) ? 'deleted' : 'failed']++;
            }
        }
    }

    /**
     * 读取任务活动时间。
     *
     * @param string $directory 已解析的工作区路径
     * @return int|false 标记修改时间
     */
    private function lastActivity($directory)
    {
        $marker = $directory . '/' . self::ACTIVITY;
        clearstatcache(true, $marker);
        return !is_link($marker) && is_file($marker) ? @filemtime($marker) : false;
    }

    /**
     * 仅接受新旧两种已知工作区路径。
     *
     * @param mixed $directory 会话或扫描提供的路径
     * @return string|false 校验后的实际路径
     */
    private function resolveJob($directory)
    {
        if (!is_string($directory) || strpos($directory, $this->storagePath) !== 0) {
            return false;
        }
        $relative = substr($directory, strlen($this->storagePath));
        $prefix = preg_quote(self::DIRECTORY, '#');
        if (!preg_match('#^(?:' . $prefix . '[a-f0-9]{32}|cache/backup_restore_[a-z0-9.]+)/$#D', $relative)) {
            return false;
        }
        return $this->resolve(rtrim($relative, '/'));
    }

    /**
     * 检查实际目录位于指定存储路径且没有链接重定向。
     *
     * @param string $relative 存储根目录下的路径
     * @return string|false 校验后的实际路径
     */
    private function resolve($relative)
    {
        $root = realpath($this->storagePath);
        $path = $this->storagePath . $relative;
        $actual = realpath($path);
        if ($root === false || $actual === false || is_link($path) || !is_dir($path)) {
            return false;
        }
        $actual = str_replace('\\', '/', $actual);
        $expected = rtrim(str_replace('\\', '/', $root), '/') . '/' . $relative;
        return $this->samePath($actual, $expected) ? $actual : false;
    }

    /**
     * 删除校验后的工作区，子目录也必须与实际路径一致。
     *
     * @param string $directory 已解析的目录
     * @param bool $workspaceRoot 是否为工作区根目录，活动标记最后删除
     * @return bool 是否清理成功
     */
    private function deleteTree($directory, $workspaceRoot = false)
    {
        $entries = @scandir($directory);
        if ($entries === false) {
            return false;
        }
        foreach (array_diff($entries, array('.', '..')) as $entry) {
            if ($workspaceRoot && $entry === self::ACTIVITY) {
                continue;
            }
            $path = $directory . '/' . $entry;
            if (is_link($path) || !is_dir($path)) {
                if (!@unlink($path)) {
                    return false;
                }
                continue;
            }
            $actual = realpath($path);
            if ($actual === false || !$this->samePath(str_replace('\\', '/', $actual), $path) || !$this->deleteTree($path)) {
                return false;
            }
        }
        $marker = $directory . '/' . self::ACTIVITY;
        if ($workspaceRoot && (is_link($marker) || file_exists($marker)) && !@unlink($marker)) {
            return false;
        }
        return @rmdir($directory);
    }

    /**
     * 比较实际路径，兼容 Windows 文件系统大小写。
     *
     * @param string $actual 实际路径
     * @param string $expected 预期路径
     * @return bool 两路径是否一致
     */
    private function samePath($actual, $expected)
    {
        return DIRECTORY_SEPARATOR === '\\' ? strcasecmp($actual, $expected) === 0 : $actual === $expected;
    }
}
