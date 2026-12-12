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

namespace Dou\Core\Web\Routing;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 组级属性注册器（Laravel 风格的 `Route::name('api.')->group(callable)`）
 *
 * 由 {@see Route::name()} / {@see Route::compositeModule()} 创建，链式收集组级
 * name 前缀与 compositeModule 标记，终结调用 {@see group} 时把属性入栈到当前
 * {@see RouteCollector}、执行声明回调、再出栈。组内的 resource / group / 单 verb
 * builder 在 register 时读取栈顶继承这些属性。
 *
 * 用法：
 *   Route::name('api.')->group(function () {
 *       Route::resource('book', BookController::class)->only(['index', 'show']);
 *   });
 *
 *   Route::name('admin.')->compositeModule()->group(function () {
 *       Route::resource('article', CategoryController::class)
 *           ->prefix('article/category')->sub('category'); // routeModule => article_category
 *   });
 */
class RouteGroupRegistrar
{
    /** @var RouteCollector */
    private $collector;

    /** @var string 组级 name 前缀（尾点表示前缀） */
    private $namePrefix = '';

    /** @var bool 组级 compositeModule 标记 */
    private $compositeModule = false;

    /**
     * @param RouteCollector $collector 当前路由文件累积器
     */
    public function __construct(RouteCollector $collector)
    {
        $this->collector = $collector;
    }

    /**
     * 设置组级 name 前缀（叠加到组内每条路由的默认 localBase）。
     *
     * 组级 name 始终是前缀语义：非空且末字符不是 '.' 时自动补点，避免 'api' + 'book'
     * 静默拼成 'apibook'。单条 builder 的 name() 双语义（尾点=前缀 / 无尾点=全量覆盖）不变。
     *
     * @param string $prefix 如 'api.' / 'admin.'
     * @return self
     */
    public function name($prefix)
    {
        $prefix = (string) $prefix;
        if ($prefix !== '' && substr($prefix, -1) !== '.') {
            $prefix .= '.';
        }
        $this->namePrefix = $prefix;
        return $this;
    }

    /**
     * 开启组级 compositeModule：组内凡有 ->sub() 的路由 routeModule 取复合名 module_sub。
     *
     * @return self
     */
    public function compositeModule()
    {
        $this->compositeModule = true;
        return $this;
    }

    /**
     * 终结：把组属性入栈，执行声明回调，再出栈。
     *
     * @param callable $routes 组内路由声明回调（无参）
     * @return void
     */
    public function group(callable $routes)
    {
        $this->collector->pushGroupAttributes(array(
            'name' => $this->namePrefix,
            'composite' => $this->compositeModule,
        ));
        try {
            $routes();
        } finally {
            $this->collector->popGroupAttributes();
        }
    }
}
