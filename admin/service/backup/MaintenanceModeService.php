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

namespace Dou\Admin\Service\Backup;

use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 维护模式（还原期间站点临时关闭）。
 *
 * 复用系统既有 `site_closed` 开关（前台 / API 拦截，后台放行），并把「开启前的原值」
 * 持久化到 storage/state/maintenance.json：还原完成 / 中止后按原值恢复，避免
 * 「还原任务中断 → 站点永久关闭」的死锁；后台首页横幅提示 + 还原点页面提供手动恢复入口。
 *
 * 兼容 PHP 5.6+。
 */
class MaintenanceModeService
{
    /** @var string 站点根（结尾带 /） */
    private $rootPath;

    /** @var string 状态文件绝对路径 */
    private $stateFile;

    /**
     * @param string $rootPath 站点根目录
     */
    public function __construct($rootPath)
    {
        $this->rootPath = rtrim(str_replace('\\', '/', (string) $rootPath), '/') . '/';
        $this->stateFile = $this->rootPath . 'storage/state/maintenance.json';
    }

    /**
     * 开启维护模式（幂等：已开启时保留最初的「原值」，不覆盖）。
     *
     * @param string $reason 触发原因（如 restore:snapshot 目录名）
     * @return array array('ok' => bool, 'was_closed' => bool, 'error' => string)
     */
    public function enable($reason = '')
    {
        $state = $this->state();
        if ($state === null) {
            $wasClosed = (bool) Config::get('site.site_closed', false);
            $state = array(
                'was_closed' => $wasClosed,
                'since' => time(),
                'reason' => (string) $reason,
            );
            $dir = dirname($this->stateFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            if (@file_put_contents($this->stateFile, json_encode($state), LOCK_EX) === false) {
                return array('ok' => false, 'was_closed' => $wasClosed, 'error' => '无法写入维护状态文件');
            }
        }

        if (!$this->setSiteClosed(true)) {
            return array('ok' => false, 'was_closed' => !empty($state['was_closed']), 'error' => '无法开启维护模式');
        }

        return array('ok' => true, 'was_closed' => !empty($state['was_closed']), 'error' => '');
    }

    /**
     * 恢复维护模式开启前的 site_closed 原值（幂等）。
     *
     * @return void
     */
    public function restore()
    {
        $state = $this->state();
        if ($state === null) {
            return;
        }
        if ($this->setSiteClosed(!empty($state['was_closed']))) {
            @unlink($this->stateFile);
        }
    }

    /**
     * 判定无进度文件的维护标记是否已超过兜底时限。
     *
     * @param int $seconds 超时阈值
     * @return bool 是否超过阈值
     */
    public function isOrphaned($seconds)
    {
        $state = $this->state();
        return $state !== null && isset($state['since']) && time() - (int) $state['since'] > (int) $seconds;
    }

    /**
     * 维护状态（不存在时返回 null）。
     *
     * @return array|null array('was_closed' => bool, 'since' => int, 'reason' => string)
     */
    public function state()
    {
        if (!is_file($this->stateFile)) {
            return null;
        }
        $state = json_decode((string) @file_get_contents($this->stateFile), true);

        return is_array($state) ? $state : null;
    }

    /**
     * 是否存在由还原流程开启的维护模式。
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->state() !== null;
    }

    /**
     * 写 site_closed（DB + 本请求内 Config 同步）。
     *
     * @param bool $closed 是否关闭站点
     * @return bool 是否保存成功
     */
    protected function setSiteClosed($closed)
    {
        $value = $closed ? '1' : '0';
        try {
            DB::table('config')->where('name', 'site_closed')->update(array('value' => $value));
        } catch (\Exception $e) {
            return false;
        } catch (\Throwable $e) {
            return false;
        }
        Config::set('site.site_closed', $closed ? 1 : 0);
        return true;
    }
}
