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

namespace Dou\Front\Foundation\Routing;

use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\Snapshot\RestoreLock;
use Dou\Core\Foundation\Container\Container;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;
use Dou\Core\Web\Routing\Dispatcher;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台路由调度器（薄壳）
 *
 * 只读 Request（路由字符串已由前台入口 LangPrefixParser 剥去语言前缀），交 {@see FrontResolver}
 * 产出 {@see \Dou\Core\Web\Routing\DispatchPlan}，再交中央 {@see Dispatcher} 执行；未匹配（404）时
 * 渲染前台 page_wrong 提示。路由解析 / 子控制器 FQCN 推导 / 参数注入全部收口在 FrontResolver。
 */
class Router
{
    /**
     * 执行 dispatch 操作。
     *
     * @return Response|null 控制器 return Response 时交由入口 send；否则 null
     */
    public function dispatch()
    {
        $container = Container::getInstance();
        $request = $container->make(Request::class);

        $plan = FrontResolver::resolve($request, $container);
        if ($plan->fqcn === \Dou\Front\Controller\Plugin\PluginController::class && $plan->method === 'notify') {
            $retry = RestoreLock::paymentRetry(isset($plan->params['plugin_id']) ? $plan->params['plugin_id'] : '');
            return RestoreLock::run(ROOT_PATH, LOCK_SH, function () use ($plan, $container, $retry) {
                return RestoreLock::isActive(ROOT_PATH) ? $retry : Dispatcher::run($plan, $container);
            }, $retry);
        }
        if (Config::get('site.site_closed', false) || RestoreLock::isActive(ROOT_PATH)) {
            return new Response('<p>' . htmlspecialchars(lang('site_closed'), ENT_QUOTES, DOU_CHARSET) . '</p>', 503);
        }
        if ($plan->isNotFound()) {
            return message()->respond('page_wrong', HOME_URL);
        }

        $dispatched = Dispatcher::run($plan, $container);
        if ($dispatched instanceof Response) {
            return $dispatched;
        }

        return null;
    }
}
