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

namespace Dou\Core\Foundation\Event\Scene;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 场景处理器接口。
 *
 * 实现者通常作为一个普通 Service，由 {@see SceneRegistry} 在分发对应场景时
 * 通过工厂闭包按需构造并调用 {@see handle()}。
 */
interface SceneHandler
{
    /**
     * 处理一个场景事件。
     *
     * @param string $scene 场景名（如 {@see SceneNames::ORDER_PAID}）
     * @param array $payload 场景载荷
     * @return void
     */
    public function handle($scene, array $payload);
}
