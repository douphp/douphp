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

// -----------------------------------------------------------------------
// Dou\ 命名空间类自动注册入口
// 当前按类别依次自动注册：
// 1) 插件类（Dou\Plugin\* -> plugin/*/src/*）
// 2) Core 框架类（Dou\Core\* -> core/*）
// 3) Core 模块类（Dou\Core\Module\*，按安装模块构建映射）
// 4) Core Vendor 适配类（Dou\Vendor\*）
// 5) 端侧（Dou\{Admin|Front|Api}\{Init|Lib|Middleware|Http|Controller|Model|Service|Request|Facade|Foundation}\*）
// 6) Core 目录兜底（按命名空间片段映射）
// -----------------------------------------------------------------------
// 自动注册类别：Core 模块类（仅注册当前安装模块）
$coreModuleClassMap = array();
$douModuleMap = defined('DOU_MODULE_MAP') ? unserialize(DOU_MODULE_MAP) : array();
$installedModules = isset($douModuleMap['all_module']) && is_array($douModuleMap['all_module']) ? $douModuleMap['all_module'] : array();
foreach ($installedModules as $moduleId) {
    $className = douModuleToClassName($moduleId);
    if ($className === '') {
        continue;
    }
    $classFile = CORE_PATH . 'module/' . $className . '.php';
    if (file_exists($classFile)) {
        $coreModuleClassMap['Dou\\Core\\Module\\' . $className] = $classFile;
    }
}

spl_autoload_register(function ($className) use (
    $coreModuleClassMap
) {
    if (strncmp($className, 'Dou\\', 4) !== 0) {
        return;
    }

    // 自动注册类别：插件类（Dou\Plugin\*）
    $pluginClassFile = douResolvePluginClassFile($className);
    if ($pluginClassFile !== '' && douLoadClassFile($pluginClassFile)) {
        return;
    }
    $namespaceSuffix = substr($className, 4);
    $namespaceParts = explode('\\', $namespaceSuffix);
    $classBasename = array_pop($namespaceParts);
    $partCount = count($namespaceParts);

    // Dou\Core 动态解析：Dou\Core\Xxx\Yyy -> core/xxx/Yyy.php
    if ($partCount >= 2 && $namespaceParts[0] === 'Core') {
        $coreParts = array_slice($namespaceParts, 1);
        $coreDirParts = array_map('strtolower', $coreParts);
        $classFile = CORE_PATH . implode('/', $coreDirParts) . '/' . $classBasename . '.php';
        if (douLoadClassFile($classFile)) {
            return;
        }
    }

    // 端侧动态解析：Dou\{Admin|Front|Api}\{Init|Lib|Middleware|Http|Controller|Model|Service|Request|Facade|Foundation}\...
    if ($partCount >= 2) {
        $entryName = $namespaceParts[0];
        $layerName = $namespaceParts[1];
        if ($entryName === 'Admin' || $entryName === 'Front' || $entryName === 'Api') {
            $entryBasePath = '';
            if ($entryName === 'Admin') {
                $entryBasePath = ROOT_PATH . trim(ADMIN_DIR, '/') . '/';
            } elseif ($entryName === 'Front') {
                $entryBasePath = FRONT_PATH;
            } elseif ($entryName === 'Api') {
                $entryBasePath = API_PATH;
            }

            if ($entryBasePath !== '') {
                if ($layerName === 'Init' || $layerName === 'Lib' || $layerName === 'Middleware') {
                    $classFile = douResolveEndpointBaseClassFile($entryBasePath, $layerName, $classBasename);
                    if (douLoadClassFile($classFile)) {
                        return;
                    }
                } elseif ($layerName === 'Http' || $layerName === 'Controller' || $layerName === 'Model' || $layerName === 'Service' || $layerName === 'Request' || $layerName === 'Facade' || $layerName === 'Foundation' || $layerName === 'Contract') {
                    $subNamespaceParts = $partCount >= 3 ? array_slice($namespaceParts, 2) : array();
                    $classFile = douResolveEndpointClassFile($entryBasePath, strtolower($layerName), $subNamespaceParts, $classBasename);
                    if (douLoadClassFile($classFile)) {
                        return;
                    }
                }
            }
        }
    }
    // Core 模块映射：Dou\Core\Module\*
    if (isset($coreModuleClassMap[$className]) && douLoadClassFile($coreModuleClassMap[$className])) {
        return;
    }
    // Core Vendor 约定解析：Dou\Vendor\*
    $vendorClassFile = douResolveVendorClassFile($className);
    if ($vendorClassFile !== '' && douLoadClassFile($vendorClassFile)) {
        return;
    }

    // 兜底：按命名空间片段映射到 core 下同名目录
    $dirParts = array_map('strtolower', $namespaceParts);
    $classFile = CORE_PATH . implode('/', $dirParts) . '/' . $classBasename . '.php';
    douLoadClassFile($classFile);
});

/**
 * 文件存在时加载类文件
 *
 * @param string $classFile
 * @return bool
 */
function douLoadClassFile($classFile)
{
    if ($classFile !== '' && file_exists($classFile)) {
        require_once($classFile);
        return true;
    }
    return false;
}

/**
 * 注册升级程序类自动加载（Dou\Upgrade\* -> {baseDir}/*）
 *
 * 双端共享实现，保证升级类文件在两端加载能力严格对称：
 *   - legacy 端（upgrade/index.php）：douRegisterUpgradeAutoloader(UPGRADE_PATH)
 *   - cloud 端（_update/action.php）：douRegisterUpgradeAutoloader(U_PATH)
 * 映射规则：命名空间段映射目录统一小写、类名保原样
 * （如 Dou\Upgrade\Lib\ConfigMerge -> {baseDir}lib/ConfigMerge.php）。
 * 同一目录重复调用自动去重；文件不存在时静默放行（交后续加载器/显式 require）。
 *
 * 守卫式定义：升级包兼容函数集携带同语义兜底实现（_update/lib/legacy_functions.php）——
 * cloud 升级是「先整包覆盖、后同一请求内 include action.php」流程，当前 PHP 进程可能仍持有
 * 升级前版本的 core/autoload.php（如 v2.0 Release 20261006 无本函数），磁盘覆盖不会更新进程内
 * 已加载的函数表，由包内兜底先行注册；此后本文件被加载时守卫跳过，任何顺序下都不重复定义。
 *
 * @param string $baseDir 升级程序根目录（绝对路径，可带或不带尾斜杠）
 * @return void
 */
if (!function_exists('douRegisterUpgradeAutoloader')) {
    function douRegisterUpgradeAutoloader($baseDir)
    {
        static $registeredDirs = array();
        $baseDir = rtrim((string) $baseDir, '/\\') . '/';
        if ($baseDir === '/' || isset($registeredDirs[$baseDir])) {
            return;
        }
        $registeredDirs[$baseDir] = true;
        spl_autoload_register(function ($className) use ($baseDir) {
            if (strncmp($className, 'Dou\\Upgrade\\', 12) !== 0) {
                return;
            }
            $namespaceSuffix = substr($className, 12);
            $parts = explode('\\', $namespaceSuffix);
            $classBasename = array_pop($parts);
            $dirParts = array_map('strtolower', $parts);
            $relative = ($dirParts ? implode('/', $dirParts) . '/' : '') . $classBasename . '.php';
            douLoadClassFile($baseDir . $relative);
        });
    }
}

/**
 * 解析三端 Controller/Model/Service 规范路径
 *
 * @param string $entryBasePath
 * @param string $layer
 * @param array $subNamespaceParts
 * @param string $classBasename
 * @return string
 */
function douResolveEndpointClassFile($entryBasePath, $layer, array $subNamespaceParts, $classBasename)
{
    if (empty($subNamespaceParts)) {
        return $entryBasePath . $layer . '/' . $classBasename . '.php';
    }
    $subPath = array_map('strtolower', $subNamespaceParts);
    return $entryBasePath . $layer . '/' . implode('/', $subPath) . '/' . $classBasename . '.php';
}

/**
 * 解析端侧基础层（Init/Lib/Middleware）规范路径
 *
 * @param string $entryBasePath
 * @param string $layerName
 * @param string $classBasename
 * @return string
 */
function douResolveEndpointBaseClassFile($entryBasePath, $layerName, $classBasename)
{
    if ($layerName === 'Init') {
        return $entryBasePath . 'init/Init.php';
    }
    return $entryBasePath . strtolower($layerName) . '/' . $classBasename . '.php';
}

/**
 * 解析 Core Vendor 规范路径
 *
 * 约定：
 * Dou\Vendor\{Package}\{Class} -> core/library/{strtolower(Package)}/{Class}.php（相对网站根，由 LIBRARY_PATH 拼接）
 * Dou\Vendor\{Package}\{SubNamespace}\{Class} ->
 * core/library/{strtolower(Package)}/{strtolower(SubNamespace...)}/{Class}.php（同上）
 *
 * @param string $className
 * @return string
 */
function douResolveVendorClassFile($className)
{
    if (strncmp($className, 'Dou\\Vendor\\', 11) !== 0) {
        return '';
    }

    $namespaceSuffix = substr($className, 11);
    if ($namespaceSuffix === '') {
        return '';
    }

    $namespaceParts = explode('\\', $namespaceSuffix);
    if (count($namespaceParts) < 2) {
        return '';
    }

    $packageName = array_shift($namespaceParts);
    $classBasename = array_pop($namespaceParts);
    if ($packageName === '' || $classBasename === '') {
        return '';
    }

    $path = LIBRARY_PATH . strtolower($packageName) . '/';
    if (!empty($namespaceParts)) {
        // 目录规范：目录全小写（类文件名除外），命名空间段映射到目录时统一转小写
        $path .= implode('/', array_map('strtolower', $namespaceParts)) . '/';
    }

    return $path . $classBasename . '.php';
}

/**
 * 模块标识转 StudlyClass（snake_case -> StudlyCase）
 *
 * @param string $moduleId
 * @return string
 */
function douModuleToClassName($moduleId)
{
    $moduleId = trim(strtolower((string) $moduleId));
    if ($moduleId === '') {
        return '';
    }
    $parts = explode('_', $moduleId);
    $className = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $className .= ucfirst($part);
        }
    }
    return $className;
}

/**
 * 解析插件命名空间类文件路径
 *
 * @param string $className
 * @return string
 */
function douResolvePluginClassFile($className)
{
    if (strncmp($className, 'Dou\\Plugin\\', 11) !== 0) {
        return '';
    }

    $namespaceSuffix = substr($className, 11);
    if ($namespaceSuffix === '') {
        return '';
    }

    $namespaceParts = explode('\\', $namespaceSuffix);
    if (count($namespaceParts) < 2) {
        return '';
    }

    $pluginName = array_shift($namespaceParts);
    if ($pluginName === '') {
        return '';
    }

    $classBasename = array_pop($namespaceParts);
    if ($classBasename === '') {
        return '';
    }

    $classPath = $classBasename . '.php';
    if (!empty($namespaceParts)) {
        // 目录规范：目录全小写（类文件名除外），命名空间段映射到目录时统一转小写
        $classPath = implode('/', array_map('strtolower', $namespaceParts)) . '/' . $classPath;
    }

    $pluginRoot = ROOT_PATH . 'plugin/' . strtolower($pluginName) . '/';
    $newPath = $pluginRoot . $classPath;
    if (file_exists($newPath)) {
        return $newPath;
    }

    // 兼容把类文件放在 plugin/<name>/src/ 下的目录结构。
    return $pluginRoot . 'src/' . $classPath;
}
