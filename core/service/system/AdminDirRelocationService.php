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
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台目录更名的独立请求及一次性任务文件。
 */
class AdminDirRelocationService
{
    const QUERY_KEY = '_admin_dir_relocate';
    const TTL = 3600;

    /**
     * 判断目录名是否合法且不占用系统目录。
     *
     * @param string $dir 目录名称
     * @return bool 是否合法
     */
    public static function isValidName($dir)
    {
        if (!is_string($dir) || !preg_match('/^[A-Za-z0-9._-]+$/D', $dir) || $dir === '.' || $dir === '..') {
            return false;
        }
        $reserved = array('core', 'config', 'storage', 'images', 'theme', 'front', 'api', 'install', 'upgrade', 'languages', 'miniprogram', 'plugin');
        return !in_array(strtolower($dir), $reserved, true);
    }

    /**
     * 保存准备好的更名任务。
     *
     * @param string $oldDir 当前后台目录
     * @param string $newDir 目标后台目录
     * @return string|false 跳转所需令牌，写入失败返回 false
     */
    public static function create($oldDir, $newDir)
    {
        self::removeExpired();
        $dir = STORAGE_PATH . 'tmp/';
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            return false;
        }
        $token = Str::randomHex(16);
        $file = self::taskPath($token);
        $json = json_encode(array('old_dir' => $oldDir, 'new_dir' => $newDir, 'created_at' => time()));
        if ($json === false || @file_put_contents($file, $json, LOCK_EX) !== strlen($json)) {
            @unlink($file);
            return false;
        }
        return $token;
    }

    /**
     * 识别由更名任务自行负责清理的临时文件。
     *
     * @param string $name 文件名
     * @return bool 是否为更名任务文件
     */
    public static function isTaskFile($name)
    {
        return preg_match('/^admin_dir_relocate_[a-f0-9]{64}\.json$/D', $name) === 1;
    }

    /**
     * 清理超过一小时的任务及旧版引导脚本。
     *
     * @return void
     */
    public static function removeExpired()
    {
        $now = time();
        foreach (array('tmp/' => 'json', 'cache/tmp/' => 'php') as $dir => $extension) {
            foreach ((array) glob(STORAGE_PATH . $dir . 'admin_dir_relocate_*.' . $extension) as $file) {
                $name = basename($file);
                if (($extension === 'json' ? self::isTaskFile($name) : preg_match('/^admin_dir_relocate_[a-f0-9]{32}\.php$/D', $name))
                    && !is_link($file) && is_file($file)) {
                    $modified = @filemtime($file);
                    if ($modified !== false && $now - $modified >= self::TTL) {
                        @unlink($file);
                    }
                }
            }
        }
    }

    /**
     * 在站点根入口执行已授权的更名任务。
     *
     * @param Request $request 当前请求
     * @return Response 更名结果
     */
    public static function handle(Request $request)
    {
        $headers = array('Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer', 'Content-Type' => 'text/html; charset=utf-8');
        if ($request->method() !== 'GET') {
            $headers['Allow'] = 'GET';
            return new Response('Method Not Allowed', 405, $headers);
        }
        $token = $request->query(self::QUERY_KEY);
        if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/D', $token)) {
            return new Response('Denied', 403, $headers);
        }
        $file = self::taskPath($token);
        if (is_link($file) || !is_file($file)) {
            return new Response('Expired', 410, $headers);
        }
        $task = json_decode((string) @file_get_contents($file), true);
        if (!isset($task['created_at']) || !is_int($task['created_at']) || time() - $task['created_at'] >= self::TTL) {
            @unlink($file);
            return new Response('Expired', 410, $headers);
        }
        if (!isset($task['old_dir'], $task['new_dir']) || !self::isValidName($task['old_dir'])
            || !self::isValidName($task['new_dir']) || $task['old_dir'] !== ADMIN_DIR
            || $task['new_dir'] !== strtolower($task['new_dir']) || $task['old_dir'] === $task['new_dir']) {
            @unlink($file);
            return new Response('Denied', 403, $headers);
        }
        // 只有成功移除任务文件的请求能继续更名。
        if (!@unlink($file)) {
            return new Response('Expired', 410, $headers);
        }
        $result = self::relocate($task['old_dir'], $task['new_dir']);
        $base = rtrim(str_replace('\\', '/', dirname($request->server('SCRIPT_NAME', '/index.php'))), '/');
        $target = htmlspecialchars($base . '/' . ($result === 0 ? $task['old_dir'] : $task['new_dir']) . '/', ENT_QUOTES, 'UTF-8');
        $title = $result === 1 ? '修改成功' : '修改失败';
        if ($result === -1) {
            return new Response('<!doctype html><meta charset="utf-8"><title>' . $title
                . '</title><p>后台目录已更名，但无法保存目录状态或恢复原目录，请检查服务器日志。</p>', 500, $headers);
        }
        $message = $result === 1 ? '后台目录修改成功，3 秒后跳转到新后台地址……' : '后台目录修改失败，请稍后重试，3 秒后返回原后台……';
        return new Response('<!doctype html><html><head><meta charset="utf-8"><title>' . $title
            . '</title><meta http-equiv="refresh" content="3; url=' . $target . '"></head><body><p>' . $message
            . '</p><p><a href="' . $target . '">如未自动跳转，请点此进入</a></p></body></html>', 200, $headers);
    }

    /**
     * 先准备状态文件，再更名后台路径并提交状态。
     *
     * @param string $oldDir 当前后台目录
     * @param string $newDir 目标后台目录
     * @return int 1 表示成功，0 表示失败，-1 表示更名后无法回退
     */
    private static function relocate($oldDir, $newDir)
    {
        $stateDir = STORAGE_PATH . 'state/';
        if (!is_dir($stateDir) && !@mkdir($stateDir, 0777, true) && !is_dir($stateDir)) {
            return 0;
        }
        $staged = $stateDir . '.admin_dir_' . Str::randomHex(16) . '.tmp';
        $content = "<?php\n\$admining = " . var_export($newDir, true) . ";\n";
        try {
            if (@file_put_contents($staged, $content, LOCK_EX) !== strlen($content)
                || !self::renameDirectory(ROOT_PATH . $oldDir, ROOT_PATH . $newDir)) {
                return 0;
            }
            $state = $stateDir . 'admin_dir.php';
            if (!@rename($staged, $state)) {
                if (self::renameDirectory(ROOT_PATH . $newDir, ROOT_PATH . $oldDir)) {
                    return 0;
                }
                error_log('[admin directory relocation] Failed to publish admin_dir.php and restore ' . $oldDir);
                return -1;
            }
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($state, true);
            }
            $compile = STORAGE_PATH . 'cache/template/';
            if (is_dir($compile . $oldDir) && !file_exists($compile . $newDir)) {
                @rename($compile . $oldDir, $compile . $newDir);
            }
            return 1;
        } finally {
            if (is_file($staged)) {
                @unlink($staged);
            }
        }
    }

    /**
     * 在目标未占用时尝试更名，兼容 Windows 瞬时文件锁。
     *
     * @param string $source 旧路径
     * @param string $target 新路径
     * @return bool 更名是否成功
     */
    private static function renameDirectory($source, $target)
    {
        for ($i = 0; $i < 3; $i++) {
            clearstatcache();
            if (!is_dir($source) || file_exists($target) || is_link($target)) {
                return false;
            }
            if (@rename($source, $target)) {
                return true;
            }
            usleep(300000);
        }
        return false;
    }

    /**
     * 从令牌推导任务文件路径，磁盘上仅保存令牌哈希。
     *
     * @param string $token 一次性令牌
     * @return string 任务文件绝对路径
     */
    private static function taskPath($token)
    {
        return STORAGE_PATH . 'tmp/admin_dir_relocate_' . hash('sha256', $token) . '.json';
    }
}
