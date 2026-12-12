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

namespace Dou\Core\Foundation\Provider;

use Dou\Core\Foundation\Container\Container;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 碎片化数据访问能力 Provider：将 DataServiceContract 绑定到对应实现。
 *
 * data 已是系统核心模块（不可卸载），无条件绑定真实现 {@see \Dou\Core\Service\Data\DataService}。
 */
class DataServiceProvider
{
    /**
     * 注册容器工厂。允许重复调用，覆盖前一次的工厂闭包。
     *
     * @param Container $container
     * @return void
     */
    public static function register(Container $container)
    {
        $container->factory('Dou\\Core\\Contract\\DataServiceContract', function ($c) {
            unset($c);
            return new \Dou\Core\Service\Data\DataService();
        });
    }
}
