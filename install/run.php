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
if (!defined('IN_DOUCO') || !defined('IS_INSTALL')) {
    die('Hacking attempt');
}

// 基础路径与协议（不复用 core/bootstrap.php：bootstrap 会触发 install 跳转、
// 并在 config/config.php 缺失时直接 fatal，与 install 作为「初次安装入口」的定位冲突）
define('ROOT_PATH', str_replace('\\', '/', dirname(dirname(__FILE__))) . '/');
define('INSTALL_PATH', ROOT_PATH . 'install/');
// 站点运行时存储目录（install 不经过 core/bootstrap.php，需自行定义；日志按此定位）
define('STORAGE_PATH', ROOT_PATH . 'storage/');
define('HTTP', (
    (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') ||
    (!empty($_SERVER['HTTP_FROM_HTTPS']) && strtolower($_SERVER['HTTP_FROM_HTTPS']) === 'on') ||
    (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ||
    (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
    (!empty($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower($_SERVER['HTTP_FRONT_END_HTTPS']) !== 'off') ||
    (isset($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] === 'https')
) ? 'https://' : 'http://');
define('IS_HTTPS', HTTP === 'https://');

// 站点根 URL：只剥离本站 install/index.php 入口，不能按字符串匹配任意 install/ 段，
// 否则上级目录名为 install 时会把父目录也剥掉。
$installScript = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
if ($installScript === '' && isset($_SERVER['PHP_SELF'])) {
    $installScript = str_replace('\\', '/', $_SERVER['PHP_SELF']);
}
$sitePath = '';
if ($installScript !== '') {
    $sitePath = preg_replace('#/install/index\.php$#', '', $installScript);
    if ($sitePath === $installScript) {
        // 入口地址非标准形态时按当前脚本目录回退
        $sitePath = rtrim(str_replace('\\', '/', dirname($installScript)), '/');
        $sitePath = $sitePath === '.' ? '' : $sitePath;
    }
}
define('ROOT_URL', HTTP . $_SERVER['HTTP_HOST'] . $sitePath . '/');

// core 自动加载器依赖 ADMIN_DIR/API_DIR 等常量（在 config/config.php 落盘后才有），
// 因此安装阶段只注册一个最小的 Dou\Core\* 加载器即可。
spl_autoload_register(function ($className) {
    if (strncmp($className, 'Dou\\Core\\', 9) !== 0) {
        return;
    }
    $relative = strtr(substr($className, 9), '\\', '/');
    $parts = explode('/', $relative);
    $basename = array_pop($parts);
    $directory = strtolower(implode('/', $parts));
    $classFile = ROOT_PATH . 'core/' . ($directory === '' ? '' : $directory . '/') . $basename . '.php';
    if (file_exists($classFile)) {
        require_once($classFile);
    }
});

// 额外注册 Dou\Install\* 命名空间加载器
spl_autoload_register(function ($className) {
    if (strncmp($className, 'Dou\\Install\\', 12) !== 0) {
        return;
    }
    $namespaceSuffix = substr($className, 12);
    $parts = explode('\\', $namespaceSuffix);
    $classBasename = array_pop($parts);
    $dirParts = array_map('strtolower', $parts);
    $relative = ($dirParts ? implode('/', $dirParts) . '/' : '') . $classBasename . '.php';
    $classFile = ROOT_PATH . 'install/' . $relative;
    if (file_exists($classFile)) {
        require_once($classFile);
    }
});

// 安装器日志独立落盘；storage 不可写时 Log 自动放弃写入，不打断安装流程
\Dou\Core\Infra\Log\Log::setPath(STORAGE_PATH . 'log/install/');

// DOU_ID 用作 Session 命名空间（$_SESSION[DOU_ID]，见 core/infra/session/Session.php），
// CsrfManager 通过 Session facade 在 [DOU_ID]['token'][...] 下读写令牌。install 各端独立
// 起一个稳定 id，避免与已安装站点的 admin / front session 撞键
if (!defined('DOU_ID')) {
    define('DOU_ID', 'admin_install_' . substr(md5('install'), 0, 8));
}

use Dou\Install\Foundation\Routing\Router;
use Dou\Install\Init\Init;
use Dou\Install\Support\Helper;

try {
    $ctx = (new Init())->boot();
    $map = require(ROOT_PATH . 'install/init/route.php');
    (new Router($map))->dispatch($ctx);
} catch (\Exception $e) {
    if (isset($ctx) && $ctx && $ctx->view) {
        Helper::douMsg($ctx->view, $ctx->lang, 'Install Error: ' . $e->getMessage(), '', '', 30);
    }
    Helper::plainExit('Install Error: ' . $e->getMessage());
}
