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

namespace Dou\Core\Foundation\Event\Scene\Registrars;

use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Event\Scene\SceneHandler;
use Dou\Core\Foundation\Event\Scene\SceneNames;
use Dou\Core\Foundation\Event\Scene\SceneRegistry;
use Dou\Core\Foundation\Extension\Module;
use Dou\Core\Service\Vip\VipService;
use Dou\Core\Service\Wallet\WalletService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * order.paid 场景内置处理器注册器。
 *
 * 由 {@see SceneRegistry::dispatch()} 首次触发时调用，根据
 * `module.link_order_item` 站点参数把 VIP / 钱包 / chat 套餐服务挂载到 order.paid 场景。
 *
 * 注册器自身保持幂等。
 */
class OrderPaidSceneRegistrar
{
    /** @var bool */
    private static $registered = false;

    /**
     * 执行注册。
     *
     * @return void
     */
    public static function register()
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        $keys = Config::get('module.link_order_item');
        if (!is_array($keys) || empty($keys)) {
            return;
        }

        $map = array(
            'vip' => function () {
                return new VipService();
            },
            'money' => function () {
                return new WalletService();
            },
            'aigc' => function () {
                return new \Dou\Core\Service\Aigc\SubscriptionService();
            },
        );

        foreach ($keys as $key) {
            $key = trim((string) $key);
            if ($key === '') {
                continue;
            }

            if (isset($map[$key])) {
                // 内置映射不依赖 Module::make 的命名规约，只校验功能开关
                if (Config::get('features.' . $key, false)) {
                    SceneRegistry::register(SceneNames::ORDER_PAID, $key, $map[$key]);
                }
                continue;
            }

            if (!Module::has($key)) {
                continue;
            }

            // 内置映射之外：按模块键取模块服务（命名规约 Dou\{Layer}\Service\{Studly}\{Studly}Service），
            // 实现 SceneHandler 即挂载到 order.paid。云市场模块把 cloudId 写进 link_order_item
            // 后，只要其服务实现 SceneHandler 即可自行接管付款后联动，无需改动本注册器。
            SceneRegistry::register(SceneNames::ORDER_PAID, $key, function () use ($key) {
                $service = Module::make($key);

                return $service instanceof SceneHandler ? $service : null;
            });
        }
    }
}
