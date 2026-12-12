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

use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Infra\Log\Log;
use Dou\Core\Web\Manifest\ManifestCacheGeneration;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 路由清单批量生成器
 *
 * 输入源：config/module.php、config/route.php（及可选 route_custom.php）风格规则、
 * 系统内置端点表、三端模块路由文件及 config/route/ 下的三端项目定制路由文件。
 *
 * 产出：RouteEntry[]，顺序与 PrettyRouteMatcher / BackendDeclaredMatcher 入站匹配顺序一致。
 */
class RouteManifestBuilder
{
    /**
     * 构建完整 manifest 条目列表，顺序为首页、系统内置路由、模块路由、项目定制路由。
     *
     * 前台 declared 条目统一经 {@see withPaginationSegment} 补齐分页段；
     * page / column / simple meta 模板不入清单（仅供出站，见 {@see buildRuleGroups}）。
     *
     * @return RouteEntry[]
     */
    public function build()
    {
        $entries = array();

        $entries[] = $this->buildHome();
        foreach ($this->buildSystemDeclared() as $e) {
            $entries[] = $this->withPaginationSegment($e);
        }
        foreach ($this->declaredSources() as $file => $end) {
            foreach ($this->loadDeclared($file) as $entry) {
                $entries[] = $end === null
                    ? $this->withPaginationSegment($entry)
                    : $this->buildCustomEntry($entry, $file, $end, $entries);
            }
        }

        $this->warnDuplicateNames($entries);

        return $entries;
    }

    /**
     * 构建期检查重复路由名。
     *
     * 运行期仍遵循「先注册先生效」；本方法只在清单重建时告警，避免按请求刷日志。
     * 硬性门禁由 devtools/route-audit.php 承担。
     *
     * @param RouteEntry[] $entries
     * @return void
     */
    private function warnDuplicateNames(array $entries)
    {
        $seen = array();
        foreach ($entries as $entry) {
            $name = (string) $entry->name;
            if ($name === '') {
                continue;
            }
            if (!isset($seen[$name])) {
                $seen[$name] = $entry->source;
                continue;
            }
            Log::warning('Duplicate route name', array(
                'channel' => 'route',
                'name' => $name,
                'kept' => $seen[$name],
                'dropped' => $entry->source,
            ));
        }
    }

    /**
     * 前台 declared 条目补齐分页段 `[/o{page:\d*}]`。
     *
     * 已含 `{page` 占位符（风格规则条目）的不重复追加；admin / api 条目分页走查询串，不处理。
     *
     * @param RouteEntry $entry
     * @return RouteEntry 补齐分页段的新条目；不适用时原样返回
     */
    private function withPaginationSegment(RouteEntry $entry)
    {
        if ($entry->route_type !== 'declared' || $entry->endNamespace() !== 'Front') {
            return $entry;
        }

        $pattern = (string) $entry->pattern;
        if ($pattern === '' || strpos($pattern, '{page') !== false) {
            return $entry;
        }

        $fields = $entry->toArray();
        $fields['pattern'] = $pattern . '[/o{page:\d*}]';

        return new RouteEntry($fields);
    }

    /**
     * 仅构建匹配器使用的 meta 规则视图（page / column / column_short / simple 分组）。
     *
     * 供 UrlBuilder 按分组取规则（column_short 为短地址模块家族）；不返回家族条目 / 具名条目。
     *
     * @return array {page?: array, column?: array, column_short?: array, simple?: array}
     */
    public function buildRuleGroups()
    {
        $groups = array();
        foreach ($this->buildFromRouteRules() as $entry) {
            $type = $entry->route_type;
            if (!in_array($type, array('page', 'column', 'column_short', 'simple'), true)) {
                continue;
            }
            if (!isset($groups[$type])) {
                $groups[$type] = array();
            }
            $groups[$type][] = $entry->toRuleArray();
        }
        return $groups;
    }

    /**
     * 首页条目（前台 '/'）。
     *
     * @return RouteEntry
     */
    private function buildHome()
    {
        return new RouteEntry(array(
            'name' => 'home',
            'route_type' => 'home',
            'pattern' => '',
            'module' => 'index',
            'controller' => '\\Dou\\Front\\Controller\\Index\\IndexController',
            'action' => 'index',
            'source' => 'home',
        ));
    }

    /**
     * 系统内置端点声明（前台，逐 action 一条，route_type='declared'）。
     *
     * 含 llms.txt / sitemap.xml / captcha / search / index / plugin 等端点；
     * plugin 的 finish / notify 为支付异步回调，豁免 csrf。
     *
     * @return RouteEntry[]
     */
    private function buildSystemDeclared()
    {
        $entries = array();

        // 字面端点：llms.txt / sitemap.xml（路径含 `.`，由 PrettyUrlCompiler 自动转义）
        $entries[] = $this->systemEntry('llms.txt', 'llms.txt', 'llms', '\\Dou\\Front\\Controller\\Llms\\LlmsController', 'index');
        $entries[] = $this->systemEntry('sitemap.xml', 'sitemap.xml', 'sitemap', '\\Dou\\Front\\Controller\\Sitemap\\SitemapController', 'index');

        // captcha：index / verification
        $entries[] = $this->systemEntry('captcha', 'captcha', 'captcha', '\\Dou\\Front\\Controller\\Captcha\\CaptchaController', 'index');
        $entries[] = $this->systemEntry('captcha.verification', 'captcha/verification', 'captcha', '\\Dou\\Front\\Controller\\Captcha\\CaptchaController', 'verification');

        // search：index
        $entries[] = $this->systemEntry('search', 'search', 'search', '\\Dou\\Front\\Controller\\Search\\SearchController', 'index');

        // index（前台模块直达）：index
        $entries[] = $this->systemEntry('index.endpoint', 'index', 'index', '\\Dou\\Front\\Controller\\Index\\IndexController', 'index');

        // plugin/{plugin_id}[/{action}]：5 个 action 逐条声明。
        // finish / notify 为支付网关外部异步回调（无 session / 无令牌），声明式豁免 csrf。
        $pluginParams = array('plugin_id' => '[a-zA-Z][a-zA-Z0-9_-]*');
        $csrfExempt = array('without_middleware' => array('csrf'));
        $entries[] = $this->systemEntry('plugin.start', 'plugin/{plugin_id}/start', 'plugin', '\\Dou\\Front\\Controller\\Plugin\\PluginController', 'start', $pluginParams);
        $entries[] = $this->systemEntry('plugin.finish', 'plugin/{plugin_id}/finish', 'plugin', '\\Dou\\Front\\Controller\\Plugin\\PluginController', 'finish', $pluginParams, $csrfExempt);
        $entries[] = $this->systemEntry('plugin.notify', 'plugin/{plugin_id}/notify', 'plugin', '\\Dou\\Front\\Controller\\Plugin\\PluginController', 'notify', $pluginParams, $csrfExempt);
        $entries[] = $this->systemEntry('plugin.status', 'plugin/{plugin_id}/status', 'plugin', '\\Dou\\Front\\Controller\\Plugin\\PluginController', 'status', $pluginParams);
        $entries[] = $this->systemEntry('plugin', 'plugin/{plugin_id}', 'plugin', '\\Dou\\Front\\Controller\\Plugin\\PluginController', 'index', $pluginParams);

        return $entries;
    }

    /**
     * 构造一条系统内置 declared 条目（统一字段默认值）。
     *
     * @param string $name 路由名（点分）
     * @param string $pattern URL pattern
     * @param string $module 模块名
     * @param string $controller 控制器 FQCN
     * @param string $action 动作名
     * @param array $params 占位符正则约束
     * @param array $mw 路由级中间件细化字段（middleware / without_middleware / middleware_params /
     *                  skip_all_middleware），缺省为空（全走默认栈）
     * @return RouteEntry
     */
    private function systemEntry($name, $pattern, $module, $controller, $action, array $params = array(), array $mw = array())
    {
        $fields = array(
            'name' => $name,
            'route_type' => 'declared',
            'pattern' => $pattern,
            'params' => $params,
            'module' => $module,
            'controller' => $controller,
            'action' => $action,
            'source' => 'system:' . $name,
        );

        return new RouteEntry(array_merge($fields, $mw));
    }

    /**
     * 出站规则视图条目（page / column / column_short / simple，按 RouteRules 顺序）。
     *
     * 保留 meta 模板（{module} 占位符），仅供 UrlBuilder 出站生成；不进入入站清单。
     * 同一规则的多个条目按 RouteRules 顺序排列。
     *
     * @return RouteEntry[]
     */
    private function buildFromRouteRules()
    {
        $entries = array();
        $groups = RouteRules::getSelectedRuleGroups();

        // 顺序与 PrettyRouteMatcher::loadRoutePatterns 一致：page → column → column_short → simple
        $order = array('page', 'column', 'column_short', 'simple');
        foreach ($order as $type) {
            if (empty($groups[$type])) {
                continue;
            }
            foreach ($groups[$type] as $idx => $rule) {
                $entries[] = new RouteEntry(array(
                    'name' => null,
                    'route_type' => $type,
                    'pattern' => isset($rule['pattern']) ? $rule['pattern'] : '',
                    'params' => isset($rule['params']) && is_array($rule['params']) ? $rule['params'] : array(),
                    'target' => isset($rule['target']) ? $rule['target'] : null,
                    'module_fixed' => isset($rule['module_fixed']) ? $rule['module_fixed'] : null,
                    'source' => 'rules:' . $type . ':' . $idx,
                ));
            }
        }

        return $entries;
    }

    /**
     * 加载单个路由文件的声明式条目。
     *
     * 支持流式声明或返回 RouteEntry[]、字段数组列表，统一规范化为 RouteEntry。
     *
     * @param string $file 路由文件绝对路径
     * @return RouteEntry[]
     */
    private function loadDeclared($file)
    {
        $collector = new RouteCollector($file);
        Route::useCollector($collector);
        try {
            $loaded = $this->includeRouteFile($file);
        } finally {
            Route::useCollector(null);
        }

        $entries = $collector->flush();
        if (!is_array($loaded)) {
            return $entries;
        }

        foreach ($loaded as $row) {
            if ($row instanceof RouteEntry) {
                $entries[] = $row;
                continue;
            }
            if (!is_array($row)) {
                continue;
            }
            if (!isset($row['route_type']) || $row['route_type'] === '') {
                $row['route_type'] = 'declared';
            }
            if (!isset($row['source']) || $row['source'] === '') {
                $name = isset($row['name']) ? $row['name'] : '';
                $row['source'] = 'declared:' . str_replace('\\', '/', $file) . ':' . $name;
            }
            $entries[] = new RouteEntry($row);
        }

        return $entries;
    }

    /**
     * 规范化并校验项目定制路由。
     *
     * @param RouteEntry $entry 待注册的定制路由
     * @param string $file 定制路由文件绝对路径
     * @param string $end 目录对应的端命名空间
     * @param RouteEntry[] $entries 已注册的路由
     * @return RouteEntry 校验通过的定制路由
     */
    private function buildCustomEntry(RouteEntry $entry, $file, $end, array $entries)
    {
        if ($entry->route_type !== 'declared' || $entry->endNamespace() !== $end) {
            throw new \LogicException(sprintf('Invalid %s custom route in %s (route %s, controller %s)',
                $end, $file, $entry->name, $entry->controller));
        }

        $fields = $entry->toArray();
        $fields['pattern'] = trim((string) $entry->pattern, '/');
        $entry = $this->withPaginationSegment(new RouteEntry($fields));
        $regex = PrettyUrlCompiler::compileToRegex($entry->pattern, $entry->params);
        $rootMatch = @preg_match($regex, '');
        if ($rootMatch === false) {
            throw new \LogicException(sprintf('Invalid custom route pattern "%s" in %s', $entry->pattern, $file));
        }
        if ($rootMatch === 1) {
            throw new \LogicException(sprintf('Custom route "%s" in %s matches the reserved root path', $entry->pattern, $file));
        }

        $name = (string) $entry->name;
        foreach ($entries as $registered) {
            if ($name !== '' && $name === (string) $registered->name) {
                throw new \LogicException(sprintf('Duplicate custom route name "%s" in %s (already declared by %s)',
                    $name, $file, $registered->source));
            }
            if ($entry->pattern === $registered->pattern && $end === $registered->endNamespace()
                && $this->methodsOverlap($entry, $registered)) {
                throw new \LogicException(sprintf('Conflicting %s custom route pattern "%s" in %s (already declared by %s)',
                    $end, $entry->pattern, $file, $registered->source));
            }
        }

        return $entry;
    }

    /**
     * 判断两条路由是否接受相同的 HTTP 方法。
     *
     * @param RouteEntry $entry 定制路由
     * @param RouteEntry $registered 已注册的路由
     * @return bool 是否重叠
     */
    private function methodsOverlap(RouteEntry $entry, RouteEntry $registered)
    {
        $methods = $entry->methods ?: $registered->methods;
        foreach ($methods as $method) {
            if ($entry->acceptsMethod($method) && $registered->acceptsMethod($method)) {
                return true;
            }
        }

        return empty($methods);
    }

    /**
     * 取声明式路由文件的绝对路径清单。
     *
     * 与清单加载顺序一致，模块文件在前，项目定制文件在后。
     *
     * @return string[] 归一化（'/' 分隔）的绝对路径
     */
    public function declaredSourceFiles()
    {
        return array_keys($this->declaredSources());
    }

    /**
     * 收集路由声明文件及项目定制目录对应的端。
     *
     * @return array<string, string|null> 绝对路径映射到端命名空间，模块文件的值为 null
     */
    private function declaredSources()
    {
        $files = array();
        $dirs = array(
            array($this->endRoutePath('FRONT_PATH', 'front'), null),
            array($this->endRoutePath(null, 'admin'), null),
            array($this->endRoutePath('API_PATH', 'api'), null),
        );
        if (defined('CONFIG_PATH')) {
            $custom = rtrim(CONFIG_PATH, '/\\') . '/route/';
            $dirs[] = array($custom . 'front/', 'Front');
            $dirs[] = array($custom . 'admin/', 'Admin');
            $dirs[] = array($custom . 'api/', 'Api');
        }

        foreach ($dirs as $source) {
            list($dir, $end) = $source;
            if ($dir === null || !is_dir($dir)) {
                continue;
            }
            foreach ((array) glob($dir . '*.php') as $file) {
                if (is_file($file)) {
                    $files[str_replace('\\', '/', $file)] = $end;
                }
            }
        }

        return $files;
    }

    /**
     * 清单来源指纹：模块文件 mtime + size、定制文件与路由配置内容哈希、站点风格快照、清缓存世代。
     *
     * 风格规则在构建期按 site.route_* / site.short_url_module 展开成具体 pattern，
     * 因此这些字段必须进入指纹，否则后台切换风格后入站仍按旧清单匹配。
     *
     * features 不单独入快照：它由 config/module.php 派生（已用内容哈希覆盖），且 admin 端
     * 额外注入 sort / slug，按端纳入会造成前台与后台指纹互斥。
     * domain / root_url / language / rewrite 与规则展开无关，同样不得纳入。
     *
     * @return string
     */
    public function sourceFingerprint()
    {
        $parts = array();
        foreach ($this->declaredSources() as $file => $end) {
            $parts[] = $end === null
                ? $file . ':' . (int) @filemtime($file) . ':' . (int) @filesize($file)
                : $file . ':' . (string) @md5_file($file);
        }

        $configPath = defined('CONFIG_PATH') ? CONFIG_PATH : '';
        foreach (array('route.php', 'module.php', 'route_custom.php') as $name) {
            $cfg = $configPath . $name;
            $parts[] = $cfg . ':' . (is_file($cfg) ? (string) @md5_file($cfg) : '');
        }

        $snapshot = array(
            'route_page' => (string) Config::get('site.route_page', ''),
            'route_column' => (string) Config::get('site.route_column', ''),
            'route_simple' => (string) Config::get('site.route_simple', ''),
            'short_url_module' => (string) Config::get('site.short_url_module', ''),
        );
        $parts[] = 'site:' . md5(serialize($snapshot));

        $parts[] = 'gen:' . ManifestCacheGeneration::current();

        return md5(implode('|', $parts));
    }

    /**
     * 在独立方法作用域内 include 路由声明文件，避免 include 文件中的变量污染调用方作用域。
     *
     * @param string $file 绝对路径
     * @return mixed include 文件的 return 值
     */
    private function includeRouteFile($file)
    {
        return include $file;
    }

    /**
     * 推断各端 route 文件夹绝对路径（末尾带 'route/'，推断失败返回 null）。
     *
     * 优先用入口常量（FRONT_PATH / API_PATH）；admin 端用 ROOT_PATH + ADMIN_DIR；
     * 均缺失时回退到 ROOT_PATH + 端名。
     *
     * @param string|null $constName
     * @param string $endLower 'front' | 'admin' | 'api'
     * @return string|null
     */
    private function endRoutePath($constName, $endLower)
    {
        if ($constName !== null && defined($constName)) {
            return rtrim(constant($constName), '/\\') . DIRECTORY_SEPARATOR . 'route' . DIRECTORY_SEPARATOR;
        }
        if ($endLower === 'admin' && defined('ROOT_PATH') && defined('ADMIN_DIR')) {
            return rtrim(ROOT_PATH, '/\\') . DIRECTORY_SEPARATOR . trim(ADMIN_DIR, '/') . DIRECTORY_SEPARATOR . 'route' . DIRECTORY_SEPARATOR;
        }
        if (defined('ROOT_PATH')) {
            return rtrim(ROOT_PATH, '/\\') . DIRECTORY_SEPARATOR . $endLower . DIRECTORY_SEPARATOR . 'route' . DIRECTORY_SEPARATOR;
        }
        return null;
    }
}
