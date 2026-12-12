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

namespace Dou\Admin\Foundation\Routing;

use Dou\Core\Foundation\Container\Container;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;
use Dou\Core\Web\Routing\Dispatcher;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台路由调度器（薄壳）
 *
 * URL 格式：admin/index.php?route=article/edit；路径中间数字段即 id（route=product/123/edit）。
 * 只读 Request（路由字符串由入口写入），交 {@see AdminResolver} 经位置解析产出
 * {@see \Dou\Core\Web\Routing\DispatchPlan}，再交中央 {@see Dispatcher} 在中间件管道内执行；
 * 未匹配（404）时重定向到后台首页并携带 page_wrong 提示。路由参数经 Request 独立路由袋注入，不写超全局。
 */
class Router
{
    /**
     * 执行 dispatch 操作。
     *
     * @return Response|null
     */
    public function dispatch()
    {
        $container = Container::getInstance();
        $request = $container->make(Request::class);

        $plan = AdminResolver::resolve($request, $container);
        if ($plan->isMethodNotAllowed()) {
            $response = redirect(route('admin.index'))->with('error', lang('page_wrong'));
            if ($plan->allowedMethods) {
                $response->setHeader('Allow', implode(', ', $plan->allowedMethods));
            }
            return $response;
        }
        if ($plan->isNotFound()) {
            return redirect(route('admin.index'))->with('error', lang('page_wrong'));
        }

        $dispatched = Dispatcher::run($plan, $container);
        if ($dispatched instanceof Response) {
            return $dispatched;
        }

        return null;
    }
}
