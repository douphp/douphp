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

namespace Dou\Api\Controller\Pay;

use Dou\Core\Foundation\Extension\Module;
use Dou\Core\Infra\Log\Log;
use Dou\Core\Infra\Plugin\Dto\PaymentCallbackPayload;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 支付异步回调统一入口（route=pay/{plugin_id}/notify）。
 *
 * API 端不再为单个网关维护专属回调控制器：按 plugin_id 解析支付 Provider，
 * 由插件自行验签与处理业务，控制器只负责输出原始响应（XML / 纯文本）。
 */
class PaymentNotifyController
{
    /**
     * @param Request $request
     * @return Response
     */
    public function notify(Request $request)
    {
        $pluginId = strtolower(trim((string) $request->route('plugin_id', '')));
        if ($pluginId === '' || preg_match('/^[a-z0-9_-]+$/', $pluginId) !== 1) {
            return $this->respond('fail');
        }

        $provider = $this->provider($pluginId);
        if ($provider === null) {
            return $this->respond('fail');
        }

        // 业务参数只来自通知正文，避免 query 与已验签原文混用。
        $data = (array) $request->post();

        try {
            $result = $provider->notify(new PaymentCallbackPayload($pluginId, $data, $request->rawBody(), $request->headers()));
        } catch (\Exception $e) {
            Log::orderEvent('payment_notify_failed', array('source' => 'api', 'gateway' => $pluginId, 'reason' => 'handler_exception'), 'error');
            return $this->respond('fail', 500);
        } catch (\Throwable $e) {
            Log::orderEvent('payment_notify_failed', array('source' => 'api', 'gateway' => $pluginId, 'reason' => 'handler_error'), 'error');
            return $this->respond('fail', 500);
        }

        return $result instanceof Response ? $result : $this->respond($result);
    }

    /**
     * 解析支付 Provider。
     *
     * @param string $pluginId
     * @return mixed
     */
    private function provider($pluginId)
    {
        $registry = Module::make('plugin.registry_aggregator');
        if (!is_object($registry) || !method_exists($registry, 'payment')) {
            return null;
        }

        $payment = $registry->payment();
        if (!is_object($payment) || !method_exists($payment, 'provider')) {
            return null;
        }

        return $payment->provider($pluginId);
    }

    /**
     * 输出网关原始响应：XML 用 application/xml，其余按纯文本返回。
     *
     * @param string $body
     * @return Response
     */
    private function respond($body, $statusCode = 200)
    {
        $body = (string) $body;
        $trimmed = ltrim($body);
        $isXml = strncmp($trimmed, '<?xml', 5) === 0 || strncmp($trimmed, '<xml', 4) === 0;

        return new Response($body, $statusCode, array(
            'Content-Type' => $isXml ? 'application/xml; charset=utf-8' : 'text/plain; charset=utf-8',
        ));
    }
}
