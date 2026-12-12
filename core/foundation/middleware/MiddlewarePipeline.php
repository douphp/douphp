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

namespace Dou\Core\Foundation\Middleware;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 中间件管道
 *
 * 将多个中间件组合成链式调用：
 *   Pipeline::make([new AuthMiddleware(...), new PermissionMiddleware(...)])
 *       ->run(function() { $controller->action(); });
 *
 * 兼容 PHP 5.6–8.5。
 */
class MiddlewarePipeline
{
    /** @var MiddlewareInterface[] */
    private $middlewares;

    /**
     * @param MiddlewareInterface[] $middlewares 按执行顺序排列
     */
    public function __construct(array $middlewares = array())
    {
        $this->middlewares = $middlewares;
    }

    /**
     * 静态工厂方法。
     *
     * @param MiddlewareInterface[] $middlewares
     * @return static
     */
    public static function make(array $middlewares = array())
    {
        return new static($middlewares);
    }

    /**
     * 执行管道，最终调用 $then。
     *
     * @param callable $then 最终处理器（控制器动作）
     * @return mixed
     */
    public function run($then)
    {
        $chain = array_reduce(
            array_reverse($this->middlewares),
            function ($carry, $middleware) {
                return function () use ($middleware, $carry) {
                    return $middleware->handle($carry);
                };
            },
            $then
        );

        return $chain();
    }
}
