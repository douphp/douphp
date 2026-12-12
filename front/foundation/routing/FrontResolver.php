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

use Dou\Core\Facade\View;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Container\Container;
use Dou\Core\Foundation\Extension\Module;
use Dou\Core\Foundation\Middleware\MiddlewareRegistry;
use Dou\Core\Infra\Log\Log;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Routing\DispatchPlan;
use Dou\Core\Web\Routing\FormTargetBinder;
use Dou\Core\Web\Routing\MethodResolver;
use Dou\Front\Service\Init\ThemeExtensionLoader;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台端 Resolver（纯声明式）
 *
 * 以 {@see PrettyRouteMatcher} 唯一外观 URL 解析来源匹配前台 declared 条目（系统内置端点 +
 * front/route/*.php 业务条目），直接读取命中条目的显式 controller FQCN。
 *
 * 首页空串经匹配器短路给出 IndexController；llms.txt / sitemap.xml / captcha / search /
 * plugin 等系统内置端点已在 manifest 中以 declared 条目承载，无需特殊分支。
 *
 * 路由字符串已在前台入口由 LangPrefixParser 剥去语言前缀（首页即空串）。
 */
class FrontResolver
{
    /**
     * 别名 → 中间件 FQCN 映射。
     *
     * @var array<string,string>
     */
    private static $middlewareAliases = array(
        'security_headers' => 'Dou\\Front\\Middleware\\SecurityHeadersMiddleware',
        'trust_proxy' => 'Dou\\Core\\Foundation\\Middleware\\TrustProxyMiddleware',
        'throttle' => 'Dou\\Front\\Middleware\\ThrottleMiddleware',
        'user_auth' => 'Dou\\Front\\Middleware\\UserAuthMiddleware',
        'csrf' => 'Dou\\Front\\Middleware\\CsrfMiddleware',
    );

    /**
     * 中间件定义（Resolver 组链与 route-audit 共用同一真值源）。
     *
     * @return array{aliases:array<string,string>,default_aliases:string[]}
     */
    public static function middlewareSpec()
    {
        return array(
            'aliases' => self::$middlewareAliases,
            'default_aliases' => self::defaultMiddlewareAliases(),
        );
    }

    /**
     * 前台全局默认中间件栈（别名有序）。
     *
     * 会员认证仅在 features.user 开启时入栈。
     *
     * @return string[]
     */
    private static function defaultMiddlewareAliases()
    {
        $aliases = array('security_headers', 'trust_proxy', 'throttle');
        if (Config::get('features.user', false)) {
            $aliases[] = 'user_auth';
        }
        $aliases[] = 'csrf';

        return $aliases;
    }

    /**
     * 解析当前前台请求为分发计划。
     *
     * @param Request $request
     * @param Container $container
     * @return DispatchPlan
     */
    public static function resolve(Request $request, Container $container)
    {
        $route = (string) $request->routeString();

        $result = $container->make(PrettyRouteMatcher::class)->normalize($route, $request->method());

        if (empty($result['matched'])) {
            Log::warning('Front route unmatched', array(
                'channel' => 'route',
                'route' => $route,
                'lang' => $request->routeLangSign(),
                'is_home' => ($route === '') ? 1 : 0,
            ));

            return DispatchPlan::notFound();
        }

        $routeModule = (string) $result['module'];
        $routeAction = (string) $result['action'];
        $routeSub = (string) $result['sub'];
        $params = isset($result['params']) && is_array($result['params']) ? $result['params'] : array();
        $fqcn = isset($result['controller']) ? $result['controller'] : null;

        if ($fqcn === null || $fqcn === '' || !class_exists($fqcn)) {
            Log::warning('Front route dispatch failed', array(
                'channel' => 'route',
                'route' => $route,
                'module' => $routeModule,
                'action' => $routeAction,
                'sub' => $routeSub,
                'controller' => (string) $fqcn,
            ));

            return DispatchPlan::notFound();
        }

        // 会员衍生模块闸：features.user 关闭时直接抛 DomainException，避免容器反射到 user 模块下发的类。
        Module::assertUserAvailable($routeModule);

        // 全请求统一进入声明式安全栈（含首页与 llms.txt）：默认栈对它们天然 no-op
        // （CSRF GET 放行、throttle 无配额放行、user_auth 未登记按 optional 不拦匿名），
        // 但 SecurityHeaders / TrustProxy 等全局中间件不再被无意跳过。
        // 路由级豁免（如支付回调 plugin/notify|finish 的 withoutMiddleware(['csrf'])）仍由命中条目带出。
        $middlewares = self::composeMiddlewares($container, $result);

        $request->setBaseUrl((string) (defined('ROOT_URL') ? ROOT_URL : ''));
        $request->setRoute($routeModule, $routeAction, $routeSub);
        $request->setRouteParams($params);
        $request->mergeRouteInputs($params);
        View::assign('cur', $routeModule);
        FormTargetBinder::assign(
            $routeAction,
            isset($result['name']) ? (string) $result['name'] : '',
            $params
        );
        self::loadThemeExtension($container, $routeModule, $routeAction);

        return new DispatchPlan($fqcn, MethodResolver::resolve($routeAction, $fqcn), $params, $middlewares);
    }

    /**
     * 在控制器执行之前加载主题包 ext/boot.php（此时 routeModule/routeAction 已确定）。
     *
     * @param Container $container
     * @param string $routeModule
     * @param string $routeAction
     * @return void
     */
    private static function loadThemeExtension(Container $container, $routeModule, $routeAction)
    {
        $container->make(ThemeExtensionLoader::class)
            ->loadForRoute((string) $routeModule, (string) $routeAction);
    }

    /**
     * 解析当前请求需挂载的中间件链（声明式：默认栈 + 命中条目路由级细化）。
     *
     * 默认栈顺序（secure-by-default）：安全头 -> 可信代理 -> 定向限流 -> [会员认证] -> CSRF。
     * 限流须在 TrustProxy 之后以确保 ip 可信；会员认证仅在 features.user 开启时入栈，且
     * 中间件类缺失（user 模块包未安装）时由 {@see MiddlewareRegistry} 吞掉跳过，不 fatal。
     *
     * 路由级豁免（如支付回调 plugin/notify|finish 的 `->withoutMiddleware(['csrf'])`）经
     * PrettyRouteMatcher 命中条目带出的 mw_* 字段交由 registry 过滤，与 admin 端共用同一套
     * 组装语义。
     *
     * @param Container $container
     * @param array $result PrettyRouteMatcher::normalize 结果（含 mw_* 路由级细化字段）
     * @return array
     */
    private static function composeMiddlewares(Container $container, array $result)
    {
        $registry = new MiddlewareRegistry($container, self::$middlewareAliases);

        return $registry->composeFromSpec(
            self::defaultMiddlewareAliases(),
            isset($result['mw_skip_all']) ? (bool) $result['mw_skip_all'] : false,
            isset($result['mw_without']) && is_array($result['mw_without']) ? $result['mw_without'] : array(),
            isset($result['mw_append']) && is_array($result['mw_append']) ? $result['mw_append'] : array(),
            isset($result['mw_params']) && is_array($result['mw_params']) ? $result['mw_params'] : array()
        );
    }
}
