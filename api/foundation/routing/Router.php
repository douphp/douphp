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

namespace Dou\Api\Foundation\Routing;

use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\Snapshot\RestoreLock;
use Dou\Core\Foundation\Api\ApiCodes;
use Dou\Core\Foundation\Container\Container;
use Dou\Core\Web\Http\ApiResponse;
use Dou\Core\Web\Http\Cors;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;
use Dou\Core\Web\Routing\Dispatcher;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * HTTP API 路由调度器（JSON，薄壳）
 *
 * URL：api/index.php?route=module/action；路径中间数字段即 id。只读 Request（路由字符串由入口写入），
 * 交 {@see ApiResolver} 经位置解析产出 {@see \Dou\Core\Web\Routing\DispatchPlan}，再交中央
 * {@see Dispatcher} 在中间件管道内执行；未匹配（含路由非法 / 未找到）统一渲染 NOT_FOUND 404 JSON。
 * 路由参数经 Request 独立路由袋注入，不写超全局。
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

        // CORS（security.cors，默认关闭）：预检命中时短路返回 204；普通跨域请求在路由解析前
        // 下发响应头，使后置的 404/405 JSON 与中间件提前 send() 的 401/429 同样携带跨域头。
        $preflight = Cors::preflight($request);
        if ($preflight !== null) {
            return $preflight;
        }
        Cors::apply($request);

        $plan = ApiResolver::resolve($request, $container);
        if ($plan->fqcn === \Dou\Api\Controller\Pay\PaymentNotifyController::class && $plan->method === 'notify') {
            $retry = RestoreLock::paymentRetry(isset($plan->params['plugin_id']) ? $plan->params['plugin_id'] : '');
            return RestoreLock::run(ROOT_PATH, LOCK_SH, function () use ($plan, $container, $retry) {
                return RestoreLock::isActive(ROOT_PATH) ? $retry : Dispatcher::run($plan, $container);
            }, $retry);
        }
        if (Config::get('site.site_closed', false) || RestoreLock::isActive(ROOT_PATH)) {
            return ApiResponse::error(ApiCodes::SERVER_ERROR, lang('site_closed'), array(), 503);
        }
        if ($plan->isMethodNotAllowed()) {
            $response = ApiResponse::error(
                ApiCodes::NOT_FOUND,
                'Method Not Allowed',
                array(),
                405,
                array('allow' => $plan->allowedMethods)
            );
            $response->setHeader('Allow', implode(', ', $plan->allowedMethods));
            return $response;
        }
        if ($plan->isNotFound()) {
            return ApiResponse::error(ApiCodes::NOT_FOUND, 'Not Found', array(), 404);
        }

        $dispatched = Dispatcher::run($plan, $container);
        if ($dispatched instanceof Response) {
            return $dispatched;
        }

        return null;
    }
}
