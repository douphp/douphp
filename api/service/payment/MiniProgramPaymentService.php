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

namespace Dou\Api\Service\Payment;

use Dou\Core\Domain\Order\OrderStatus;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Foundation\Extension\Module;
use Dou\Core\Infra\Log\Log;
use Dou\Core\Infra\Plugin\Contract\MiniProgramPaymentProviderInterface;
use Dou\Core\Infra\Plugin\Dto\MiniProgramPaymentContext;
use Dou\Core\Infra\Plugin\Dto\PaymentRequest;
use Dou\Core\Infra\Plugin\PluginClient;
use Dou\Core\Service\Order\OrderService as OrderCore;
use Dou\Core\Service\Payment\PaymentService;
use Dou\Front\Service\Order\CashierService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 小程序支付业务（API 端）。
 *
 * 职责：
 *   - 按插件开关 + 小程序能力生成支付方式列表；
 *   - 校验订单/插件/币种后创建或复用 pending 支付腿；
 *   - 调 Provider 的 startMiniProgram() 返回原生动作描述；
 *   - 供 CashierController 与旧 WeixinController::pay 共用，避免两套逻辑。
 */
class MiniProgramPaymentService
{
    /** @var CashierService */
    private $cashierService;

    /** @var OrderCore */
    private $order;

    /** @var PaymentService */
    private $paymentService;

    /**
     * @param CashierService $cashierService
     * @param OrderCore $order
     * @param PaymentService $paymentService
     */
    public function __construct(
        CashierService $cashierService,
        OrderCore $order,
        PaymentService $paymentService
    ) {
        $this->cashierService = $cashierService;
        $this->order = $order;
        $this->paymentService = $paymentService;
    }

    /**
     * 小程序可用支付方式列表。
     *
     * @param array $order 已由 CashierService 装饰过的订单
     * @return array
     */
    public function buildPaymentList(array $order)
    {
        $currency = isset($order['currency_code']) ? (string) $order['currency_code'] : '';
        if ($currency === '') {
            $ctx = currency()->contextForOrder($order);
            $currency = isset($ctx['code']) ? (string) $ctx['code'] : '';
        }
        $module = isset($order['module']) ? (string) $order['module'] : '';

        $registry = Module::make('plugin.registry_aggregator');
        $methods = array();

        foreach ((array) $this->order->getPaymentList($currency, $module, PluginClient::MP) as $item) {
            $slug = isset($item['id']) ? (string) $item['id'] : '';
            if ($slug === '') {
                continue;
            }
            $provider = $this->provider($registry, $slug);
            if (!$provider instanceof MiniProgramPaymentProviderInterface) {
                continue;
            }

            $methods[] = array(
                'slug' => $slug,
                'name' => isset($item['name']) ? (string) $item['name'] : $slug,
                'icon' => isset($item['image']) ? (string) $item['image'] : '',
                'default' => false,
            );
        }

        // 小程序优先展示微信支付，离线付款作为兜底；其余保持原始顺序。
        $priority = array('wxpay' => 0, 'offlinepay' => 1);
        foreach ($methods as $index => $method) {
            $methods[$index]['_sort'] = $index;
        }
        usort($methods, function ($a, $b) use ($priority) {
            $pa = isset($priority[$a['slug']]) ? $priority[$a['slug']] : 99;
            $pb = isset($priority[$b['slug']]) ? $priority[$b['slug']] : 99;
            if ($pa !== $pb) {
                return $pa < $pb ? -1 : 1;
            }
            if ($a['_sort'] === $b['_sort']) {
                return 0;
            }

            return $a['_sort'] < $b['_sort'] ? -1 : 1;
        });

        foreach ($methods as $index => $method) {
            unset($methods[$index]['_sort']);
            $methods[$index]['default'] = $index === 0;
        }

        return $methods;
    }

    /**
     * 发起小程序支付。
     *
     * @param int $userId
     * @param string $orderSn
     * @param string $payId
     * @return array 原生动作描述
     * @throws DomainException
     */
    public function start($userId, $orderSn, $payId)
    {
        $userId = (int) $userId;
        $orderSn = (string) $orderSn;
        $payId = strtolower(trim((string) $payId));

        if ($payId === '' || preg_match('/^[a-z0-9_-]+$/', $payId) !== 1) {
            throw new DomainException(lang('illegal'));
        }

        $order = DB::table('order')
            ->where('order_sn', $orderSn)
            ->where('user_id', $userId)
            ->find();
        if (!is_array($order)) {
            throw new DomainException(lang('order_not_exist'));
        }
        if ((string) $order['status'] !== OrderStatus::PENDING) {
            throw new DomainException(lang('order_status_cannot_pay'));
        }

        $order = $this->cashierService->getPayOrder($userId, $orderSn);
        if (!is_array($order)) {
            throw new DomainException(lang('order_not_exist'));
        }

        $available = false;
        foreach ($this->buildPaymentList($order) as $item) {
            if (isset($item['slug']) && (string) $item['slug'] === $payId) {
                $available = true;
                break;
            }
        }
        if (!$available) {
            throw new DomainException(lang('order_payment_invalid', lang('illegal')));
        }

        $plugin = plugin()->getWithConfig($payId);
        if (!is_array($plugin)
            || !isset($plugin['plugin_group'])
            || (string) $plugin['plugin_group'] !== 'payment'
        ) {
            throw new DomainException(lang('order_payment_invalid', lang('illegal')));
        }

        $this->paymentService->closePendingWalletIntents($orderSn, 'wallet payment disabled');

        try {
            $payment = $this->paymentService->prepareAttempt($userId, $orderSn, $payId, PluginClient::MP);
        } catch (\Exception $e) {
            Log::orderEvent('payment_start_failed', array('order_sn' => $orderSn, 'gateway' => $payId, 'client' => PluginClient::MP, 'reason' => 'attempt_write_failed'), 'error');
            throw new DomainException(lang('order_payment_start_failed'));
        }
        if (!$payment) {
            throw new DomainException(lang('order_status_cannot_pay'));
        }
        if ((float) $payment['amount'] <= 0) {
            if ($this->paymentService->tryFinalizeOrder($orderSn)) {
                return array('type' => 'paid', 'payment_sn' => '');
            }
            throw new DomainException(lang('order_payment_invalid', lang('illegal')));
        }

        $paymentSn = (string) $payment['payment_sn'];
        $logContext = array('order_sn' => $orderSn, 'payment_sn' => $paymentSn, 'gateway' => $payId, 'client' => PluginClient::MP);
        $data = $this->paymentService->requestData($payment);
        if ($payment['reused'] && isset($data['mini_action']) && is_array($data['mini_action'])) {
            Log::orderEvent('payment_started', $logContext + array('result' => 'reused'));
            return $data['mini_action'];
        }
        if ($payment['reused'] && $payId !== 'offlinepay') {
            throw new DomainException(lang('order_pay_confirming', lang('order_status_cannot_pay')));
        }

        $registry = Module::make('plugin.registry_aggregator');
        $provider = $this->provider($registry, $payId);
        if (!$provider instanceof MiniProgramPaymentProviderInterface) {
            $this->paymentService->markClosed($paymentSn, 'provider not mini program capable');
            throw new DomainException(lang('order_payment_invalid', lang('illegal')));
        }

        $appid = (string) Config::get('param.miniprogram_appid', '');
        $openid = (string) DB::table('user_sns')
            ->where('user_id', $userId)
            ->where('group', 'wxlogin')
            ->where('apptype', 'api')
            ->value('openid');
        $context = new MiniProgramPaymentContext($openid, $appid, $userId);

        try {
            $action = $provider->startMiniProgram(
                new PaymentRequest(
                    $payId, $paymentSn, $orderSn, (float) $payment['amount'], (string) $payment['currency_code'], strtotime($payment['expired_at'])
                ),
                $context
            );
            if (!is_array($action) || empty($action['type']) || (string) $action['type'] === 'none') {
                throw new DomainException(lang('order_payment_start_failed'));
            }
            $action['payment_sn'] = $paymentSn;
            if (!$this->paymentService->saveRequestData($paymentSn, array('mini_action' => $action))) {
                throw new DomainException(lang('order_payment_start_failed'));
            }
        } catch (\Exception $e) {
            throw $this->providerFailure($e, $paymentSn, $orderSn, $payId);
        } catch (\Throwable $e) {
            throw $this->providerFailure($e, $paymentSn, $orderSn, $payId);
        }

        Log::orderEvent('payment_started', $logContext + array('result' => 'created'));

        return $action;
    }

    /**
     * 统一处理 Provider 启动失败：关闭支付腿、记日志，返回可抛出的异常。
     *
     * @param \Exception|\Throwable $e
     * @param string $paymentSn
     * @param string $orderSn
     * @param string $payId
     * @return DomainException
     */
    private function providerFailure($e, $paymentSn, $orderSn, $payId)
    {
        $this->paymentService->markClosed($paymentSn, 'provider start failed');
        Log::orderEvent('payment_start_failed', array('order_sn' => $orderSn, 'payment_sn' => $paymentSn,
            'gateway' => $payId, 'client' => PluginClient::MP, 'reason' => 'gateway_start_failed'), 'error');

        return $e instanceof DomainException ? $e : new DomainException(lang('order_payment_start_failed'));
    }

    /**
     * @param mixed $registry
     * @param string $slug
     * @return mixed
     */
    private function provider($registry, $slug)
    {
        if (!is_object($registry) || !method_exists($registry, 'payment')) {
            return null;
        }
        $paymentRegistry = $registry->payment();
        if (!is_object($paymentRegistry) || !method_exists($paymentRegistry, 'provider')) {
            return null;
        }

        return $paymentRegistry->provider($slug);
    }

}
