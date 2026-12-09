<?php

/**
 * DouPHP®
 * ------------------------------------------------------------------------------------
 * Copyright (c) 2013-2026 漳州豆壳网络科技有限公司 (DouCo® Co.,Ltd.)
 *
 * 本软件基于 MIT 协议开源发布，完整协议文本见项目根目录 LICENSE 文件。
 * 网站地址：http://www.douphp.com
 * ------------------------------------------------------------------------------------
 * Author: DouCo Co.,Ltd.
 * Release Date: 2026-10-16
 */

namespace Dou\Core\Service\Snapshot;

use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 协调快照还原和支付通知的本地文件锁。
 */
class RestoreLock
{
    /**
     * 在还原协调锁内执行。
     *
     * @param string $rootPath 站点根目录
     * @param int $mode 文件锁类型
     * @param callable $callback 锁内操作
     * @param mixed $busy 锁不可用时的结果
     * @return mixed 操作结果
     */
    public static function run($rootPath, $mode, $callback, $busy)
    {
        $dir = self::stateDir($rootPath);
        if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
            return $busy;
        }
        $handle = @fopen($dir . 'restore-operation.lock', 'c');
        if ($handle === false) {
            return $busy;
        }
        try {
            if (!flock($handle, $mode | LOCK_NB)) {
                return $busy;
            }
            return $callback();
        } finally {
            fclose($handle);
        }
    }

    /**
     * 判断站点是否处于快照还原。
     *
     * @param string $rootPath 站点根目录
     * @return bool 是否处于还原
     */
    public static function isActive($rootPath)
    {
        $file = self::stateDir($rootPath) . 'maintenance.json';
        clearstatcache(true, $file);
        return is_file($file);
    }

    /**
     * 按渠道格式回应暂缓处理，要求支付渠道稍后重试。
     *
     * @param string $pluginId 支付渠道
     * @return Response 渠道失败响应
     */
    public static function paymentRetry($pluginId)
    {
        if ($pluginId === 'wxpay') {
            $response = new Response('<xml><return_code><![CDATA[FAIL]]></return_code>'
                . '<return_msg><![CDATA[maintenance]]></return_msg></xml>', 503);
            $response->setHeader('Content-Type', 'application/xml; charset=UTF-8');
            return $response;
        }
        $response = new Response('fail', 503);
        $response->setHeader('Content-Type', 'text/plain; charset=UTF-8');
        return $response;
    }

    /**
     * 还原协调状态目录。
     *
     * @param string $rootPath 站点根目录
     * @return string 状态目录
     */
    private static function stateDir($rootPath)
    {
        return rtrim($rootPath, '/\\') . '/storage/state/';
    }
}
