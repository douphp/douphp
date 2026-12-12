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

namespace Dou\Install\Service;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 安装锁文件（storage/state/install.lock）读写。
 *
 * Router 会在每次请求开始时检查 isLocked()，已锁定则强制走 LockController。
 * FinishService::finalize() 在安装成功后写入安装锁。
 */
class InstallLockService
{
    /** @var string */
    private $lockFile;

    public function __construct()
    {
        $this->lockFile = ROOT_PATH . 'storage/state/install.lock';
    }

    /**
     * 安装锁文件路径。
     *
     * @return string
     */
    public function lockFile()
    {
        return $this->lockFile;
    }

    /**
     * 是否已安装（三级判定：storage/state → storage 根 → data，任一存在即视为已安装）。
     *
     * @return bool
     */
    public function isLocked()
    {
        return file_exists($this->lockFile)
            || file_exists(ROOT_PATH . 'storage/install.lock')
            || file_exists(ROOT_PATH . 'data/install.lock');
    }

    /**
     * 写入安装锁。
     *
     * @return bool
     */
    public function lock()
    {
        $fp = @fopen($this->lockFile, 'w+');
        if (!$fp) {
            return false;
        }
        fwrite($fp, 'DOUPHP INSTALLED');
        fclose($fp);
        return true;
    }
}
