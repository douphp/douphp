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
if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

// PHP 版本检测
if (version_compare(PHP_VERSION, '5.6.0', '<')) {
    die('PHP版本过低，请升级到 PHP 5.6.0 或更高版本。');
}

// 定义应用根路径（bootstrap.php 位于 core/ 目录下，上一级为网站根）
define('ROOT_PATH', str_replace('\\', '/', dirname(dirname(__FILE__))) . '/');

// 提交配置目录（config/）与运行时存储目录（storage/）
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('STORAGE_PATH', ROOT_PATH . 'storage/');

// 未安装时跳转安装程序（须在载入 config/config.php 之前）
// 三级判定（新→旧）：storage/state/install.lock → storage/install.lock → data/install.lock
if (!file_exists(STORAGE_PATH . 'state/install.lock')
    && !file_exists(STORAGE_PATH . 'install.lock')
    && !file_exists(ROOT_PATH . 'data/install.lock')) {
    $script = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
    if ($script === '' && isset($_SERVER['PHP_SELF'])) {
        $script = str_replace('\\', '/', $_SERVER['PHP_SELF']);
    }
    // 入口脚本相对站点根的文件路径（如 index.php、admin/index.php）：
    // 既用于判断当前是否已位于安装向导，也用于精确推导站点根的 URL 路径。
    $scriptRelative = '';
    $scriptFile = isset($_SERVER['SCRIPT_FILENAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']) : '';
    $rootPath = rtrim(str_replace('\\', '/', ROOT_PATH), '/');
    if ($scriptFile !== '' && stripos($scriptFile, $rootPath . '/') === 0) {
        $scriptRelative = substr($scriptFile, strlen($rootPath) + 1);
    }

    // 只有当前入口脚本就是本站 install/ 下的脚本时才算在安装向导中；
    // 不能匹配 URL 中任意 install 段，否则上级目录名为 install 时会被误判为已安装入口。
    $onInstall = $scriptRelative !== '' && strpos($scriptRelative, 'install/') === 0;
    if (!$onInstall) {
        // 安装向导固定在站点根，须用根相对路径跳转：按当前 URL 相对拼接时，
        // 伪静态深链接（如 /article/1.html）会被浏览器解析成 /article/install/index.php。
        // 站点可安装在任意层级子目录，根路径不能按固定目录层级截断，
        // 改为从 SCRIPT_NAME 中精确剥离入口脚本的相对路径。
        $basePath = '';
        if ($script !== '') {
            if ($scriptRelative !== '') {
                $scriptSuffix = '/' . $scriptRelative;
                if (substr($script, -strlen($scriptSuffix)) === $scriptSuffix) {
                    $basePath = substr($script, 0, -strlen($scriptSuffix));
                }
            }
            if ($basePath === '') {
                // 无法匹配入口脚本位置时退化为仅剥离文件名，保留当前目录层级
                $basePath = preg_replace('#/index\.php$#', '', $script);
                if ($basePath === $script) {
                    $basePath = rtrim(str_replace('\\', '/', dirname($script)), '/');
                }
            }
        }
        header('Location: ' . $basePath . '/install/index.php');
        exit();
    }
}

// 载入站点配置文件（定义 $dbhost/$dbuser 等数据库变量及 DOU_CHARSET、ADMIN_DIR 等常量）
// 先加载 storage/state/admin_dir.php 文件（如果存在），用于定义 $admining 等变量
$adminingFile = STORAGE_PATH . 'state/admin_dir.php';
if (file_exists($adminingFile)) {
    require_once($adminingFile);
}
require_once(CONFIG_PATH . 'config.php');

// 定义DouPHP基础常量
define('CORE_PATH', ROOT_PATH . 'core/');
define('LIBRARY_PATH', CORE_PATH . 'library/');
define('FRONT_PATH', ROOT_PATH . 'front/');
define('API_PATH', ROOT_PATH . API_DIR . '/');
define('ADMIN_PATH', ROOT_PATH . ADMIN_DIR . '/');
define('MINIPROGRAM_PATH', ROOT_PATH . MINIPROGRAM_DIR . '/');
define('PLUGIN_PATH', ROOT_PATH . 'plugin/');

// 统一读取一次 config/module.php（供 autoload / Common / Router 复用）
if (!defined('DOU_MODULE_SETTING')) {
    $moduleSetting = array();
    $moduleFile = CONFIG_PATH . 'module.php';
    if (file_exists($moduleFile)) {
        $loaded = include $moduleFile;
        if (is_array($loaded)) {
            $moduleSetting = $loaded;
        }
    }
    define('DOU_MODULE_SETTING', serialize($moduleSetting));
}

if (!defined('DOU_MODULE_MAP')) {
    $douModuleMap = array(
        'column' => array(),
        'single' => array(),
        'all' => array(),
    );
    $module = unserialize(DOU_MODULE_SETTING);
    if (is_array($module)) {
        $douModuleMap['column_module'] = isset($module['column_module']) ? array_filter($module['column_module']) : array();
        $douModuleMap['single_module'] = isset($module['single_module']) ? array_filter($module['single_module']) : array();
        $douModuleMap['all_module'] = array_merge($douModuleMap['column_module'], $douModuleMap['single_module']);
    }
    define('DOU_MODULE_MAP', serialize($douModuleMap));
}

// 统一收敛 DB 配置，供 InitTrait::instantiateCoreObjects 实例化 Connection 时使用
if (!defined('DOU_DB_CONFIG')) {
    define('DOU_DB_CONFIG', serialize(array(
        'host' => isset($dbhost) ? $dbhost : '',
        'user' => isset($dbuser) ? $dbuser : '',
        'pass' => isset($dbpass) ? $dbpass : '',
        'name' => isset($dbname) ? $dbname : '',
        'prefix' => isset($prefix) ? $prefix : '',
    )));
}

// 注册自动加载（ClassMap + PSR-4）
require_once(CORE_PATH . 'autoload.php');

// 判断传输协议。
// 须在 autoload 之后：复用 Request::isSecureServer()，保证 HTTP 常量与 Request::isSecure()
// 结论一致。仅采信服务器自身变量（HTTPS / SERVER_PORT / REQUEST_SCHEME）；X-Forwarded-Proto
// 等转发头由客户端可伪造，仅当连接来自回环地址（本机反代，如 nginx → 127.0.0.1:80）或
// REMOTE_ADDR 命中 config/security.php 的 security.trusted_proxies（反代 / CDN 终止 TLS）时才采信。
$trustedProxies = array();
if (file_exists($securityConfigFile = CONFIG_PATH . 'security.php')) {
    $securityConfig = include $securityConfigFile;
    if (is_array($securityConfig) && isset($securityConfig['security']['trusted_proxies'])
        && is_array($securityConfig['security']['trusted_proxies'])) {
        $trustedProxies = $securityConfig['security']['trusted_proxies'];
    }
}
define('HTTP', \Dou\Core\Web\Http\Request::isSecureServer($_SERVER, $trustedProxies) ? 'https://' : 'http://');
define('IS_HTTPS', HTTP === 'https://');
unset($trustedProxies, $securityConfig, $securityConfigFile);

// 注册根命名空间短别名（AliasLoader 内部走惰性 class_alias）
// 已注册的短名清单：见 map 本身；插件 / 模块如需补充自身短名，可在自身引导阶段
// 再次 AliasLoader::getInstance(array(...))->register() 追加合并。
\Dou\Core\Foundation\Facade\AliasLoader::getInstance(array(
    'DB' => \Dou\Core\Facade\DB::class,
    'Session' => \Dou\Core\Facade\Session::class,
    'Storage' => \Dou\Core\Filesystem\Storage::class,
    'Request' => \Dou\Core\Facade\Request::class,
    'Route' => \Dou\Core\Facade\Route::class,
    'Url' => \Dou\Core\Facade\Url::class,
    'Check' => \Dou\Core\Support\Check::class,
    'Csrf' => \Dou\Core\Facade\Csrf::class,
    'Xss' => \Dou\Core\Facade\Xss::class,
    'Zip' => \Dou\Core\Facade\Zip::class,
    'Image' => \Dou\Core\Facade\Image::class,
    'Attachment' => \Dou\Core\Facade\Attachment::class,
    'Audit' => \Dou\Core\Facade\Audit::class,
    'Message' => \Dou\Core\Facade\Message::class,
    'View' => \Dou\Core\Facade\View::class,
    'Arr' => \Dou\Core\Support\Arr::class,
    'Num' => \Dou\Core\Support\Num::class,
    'Str' => \Dou\Core\Support\Str::class,
    'Util' => \Dou\Core\Support\Util::class,
    'Module' => \Dou\Core\Foundation\Extension\Module::class,
))->register();

// 初始化 DI 容器（单例，供路由调度器与 app() 助手使用）
// 使用方式：
//   Dou\Core\Foundation\Container\Container::getInstance()->make($className)
//   app($className) // 仅在视图/路由闭包等不便构造注入的场景使用
\Dou\Core\Foundation\Container\Container::getInstance();

// 入站路由调度器（Dou\Core\Facade\Route 门面底层实例）须在 Init::boot 之前可用：
// 三端 index.php 在 Init::boot 之前要先 `Route::setDelegate(...)` / `Route::current()`，
// 因此该绑定必须放在 bootstrap 阶段，不能放进 InitTrait::instantiateCoreObjects。
// DelegatingRouter 构造函数无依赖，可在此处早绑；UrlGenerator / RouteIdValidator 仍由 InitTrait 注册（依赖 DB::）。
\Dou\Core\Foundation\Container\Container::getInstance()->instance(
    \Dou\Core\Web\Routing\DelegatingRouter::class,
    new \Dou\Core\Web\Routing\DelegatingRouter()
);

// Request 单例须在 Init::boot 之前可用：前台 index.php 在 boot 之前要 setRouteLangSign / setRouteString
// （LangPrefixParser 剥语言前缀），且 Route::current() 的 lang/route/is_home 元信息从 Request 读取。
// Request::capture() 仅读超全局、无 DB 依赖，可在此早绑；InitTrait 后续复用同一实例。
\Dou\Core\Foundation\Container\Container::getInstance()->instance(
    \Dou\Core\Web\Http\Request::class,
    \Dou\Core\Web\Http\Request::capture()
);

// 加载 app() 全局助手（容器语法糖）
require_once(CORE_PATH . 'foundation/container/helpers.php');

// 加载 HTTP 响应全局助手（view / json / redirect / response）
require_once(CORE_PATH . 'web/http/helpers.php');

// 可选邮件类事件监听（依赖 param.* 开关，默认不发送额外邮件）
\Dou\Core\Foundation\Event\MailNotificationRegistrar::register();

// 场景分发器注册器登记（实际 register() 延迟到首次 dispatch、Config 已就绪后执行）
\Dou\Core\Foundation\Event\Scene\SceneRegistry::addBootstrapper(
    \Dou\Core\Foundation\Event\Scene\Registrars\OrderPaidSceneRegistrar::class
);
