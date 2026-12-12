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

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 路由清单（不可变可枚举数据源）
 *
 * RouteRules 负责底层 config/route.php（含可选 route_custom.php）解析；RouteManifest
 * 在其之上承载 home / declared 两类物化条目（风格规则已由 StyleRuleExpander 展开为具体
 * declared 条目）。
 *
 * 调用面：
 *   - 入站匹配：getEntries() 由 PrettyRouteMatcher 迭代消费（home / declared，不含
 *     page/column/simple meta 模板——后者已展开为具体 declared 条目）。
 *   - 出站生成：getRuleGroups() 返回 page / column / simple 分组视图（与 RouteRules::getSelectedRuleGroups()
 *     字段结构相同），独立构建（不取自 getEntries），供 UrlBuilder 读 pattern；
 *     getEntryByName() 供具名反查（如 /user/book 等声明式条目）。
 *
 * 进程级缓存：首次访问时构建，clearCache() 重置（单测 / 配置热更后调用）。
 *
 * 详细字段契约见 docs/adr/2026-06-14-route-manifest-contract.md。
 */
class RouteManifest
{
    /**
     * 落盘缓存结构版本。
     *
     * 条目字段结构变化时必须递增；版本不符时旧缓存自动重建，避免以旧结构反序列化。
     */
    const CACHE_VERSION = 3;

    /** @var RouteEntry[]|null */
    private static $entries = null;

    /** @var array<string, int>|null name → entries 数组下标 */
    private static $nameIndex = null;

    /** @var array|null page / column / simple 分组视图（供 UrlBuilder 出站生成） */
    private static $ruleGroups = null;

    /**
     * 清空进程内缓存（单测 / 配置热更后调用）。
     *
     * @return void
     */
    public static function clearCache()
    {
        self::$entries = null;
        self::$nameIndex = null;
        self::$ruleGroups = null;

        $file = self::diskCacheFile();
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * 全部 manifest 条目（按匹配器迭代顺序）。
     *
     * @return RouteEntry[]
     */
    public static function getEntries()
    {
        self::ensureBuilt();
        return self::$entries;
    }

    /**
     * 按 route_type 过滤的条目（保持原顺序）。
     *
     * @param string $type 'home' | 'static' | 'system_reserved' | 'family' | 'page' | 'column' | 'simple' | 'declared'
     * @return RouteEntry[]
     */
    public static function getEntriesByType($type)
    {
        self::ensureBuilt();
        $result = array();
        foreach (self::$entries as $e) {
            if ($e->route_type === $type) {
                $result[] = $e;
            }
        }
        return $result;
    }

    /**
     * UrlBuilder 出站生成用的 page / column / column_short / simple 分组视图。
     *
     * 仅含 page / column / column_short / simple meta 模板（家族条目 / 具名条目 / home / static
     * 不进此视图）；column_short 为短地址模块家族，供出站按模块整族选用。
     *
     * @return array {page?: array, column?: array, column_short?: array, simple?: array}
     */
    public static function getRuleGroups()
    {
        if (self::$ruleGroups !== null) {
            return self::$ruleGroups;
        }
        $builder = new RouteManifestBuilder();
        return self::$ruleGroups = $builder->buildRuleGroups();
    }

    /**
     * 按具名反查条目（承载 /user/book 等声明式条目的具名反查）。
     *
     * @param string $name 路由名（点分），如 'book.user'
     * @return RouteEntry|null 未命中返回 null
     */
    public static function getEntryByName($name)
    {
        self::ensureBuilt();
        if (!isset(self::$nameIndex[$name])) {
            return null;
        }
        return self::$entries[self::$nameIndex[$name]];
    }

    /**
     * 触发构建（内部用）。
     *
     * 优先读落盘缓存（按源文件指纹校验），命中则免去每请求 include 全部路由声明文件的开销；
     * 未命中或指纹不符时重建；Web SAPI 回写落盘缓存，CLI 仅保留进程内副本。
     *
     * @return void
     */
    private static function ensureBuilt()
    {
        if (self::$entries !== null) {
            return;
        }

        $builder = new RouteManifestBuilder();
        $fingerprint = $builder->sourceFingerprint();
        $entries = self::readDiskCache($fingerprint);
        if ($entries === null) {
            $entries = $builder->build();
            // CLI 进程只构建进程内副本：它可能未装载站点上下文，写盘会污染 Web 共享缓存，
            // 并与 Web 形成「指纹不符 → 互相重建」的乒乓。现有流程不依赖 CLI 暖缓存。
            // site / features 未就绪的 Web 入口同样不写盘，避免写入不完整清单。
            $siteReady = !empty(Config::get('site', array()));
            $featuresReady = !empty(Config::get('features', array()));
            if (!in_array(PHP_SAPI, array('cli', 'phpdbg'), true) && $siteReady && $featuresReady) {
                self::writeDiskCache($fingerprint, $entries);
            }
        }
        self::$entries = $entries;

        self::$nameIndex = array();
        foreach (self::$entries as $idx => $entry) {
            if ($entry->name === null || $entry->name === '') {
                continue;
            }
            // name 唯一性由 devtools/route-audit.php 门禁；此处遵循「先注册先生效」。
            // 重复项的构建期告警见 RouteManifestBuilder::warnDuplicateNames()。
            if (!isset(self::$nameIndex[$entry->name])) {
                self::$nameIndex[$entry->name] = $idx;
            }
        }
    }

    /**
     * 读取落盘缓存并重建条目；文件缺失 / 版本不符 / 指纹不符 / 内容损坏时返回 null。
     *
     * @param string $fingerprint 当前来源指纹
     * @return RouteEntry[]|null
     */
    private static function readDiskCache($fingerprint)
    {
        $file = self::diskCacheFile();
        if (!is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $payload = @unserialize($raw);
        if (!is_array($payload)
            || !isset($payload['version'])
            || (int) $payload['version'] !== self::CACHE_VERSION
            || !isset($payload['fingerprint'])
            || !isset($payload['entries'])
            || !is_array($payload['entries'])
        ) {
            return null;
        }
        if ($payload['fingerprint'] !== $fingerprint) {
            return null;
        }

        $entries = array();
        foreach ($payload['entries'] as $row) {
            if (!is_array($row)) {
                return null;
            }
            $entries[] = new RouteEntry($row);
        }

        return $entries;
    }

    /**
     * 回写落盘缓存（结构版本 + 指纹 + 条目全字段数组）。
     *
     * @param string $fingerprint
     * @param RouteEntry[] $entries
     * @return void
     */
    private static function writeDiskCache($fingerprint, array $entries)
    {
        $rows = array();
        foreach ($entries as $entry) {
            $rows[] = $entry->toArray();
        }

        $file = self::diskCacheFile();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $payload = array(
            'version' => self::CACHE_VERSION,
            'fingerprint' => $fingerprint,
            'entries' => $rows,
        );
        @file_put_contents($file, serialize($payload), LOCK_EX);
    }

    /**
     * 落盘缓存文件路径（storage/cache/route/）。
     *
     * @return string
     */
    private static function diskCacheFile()
    {
        $base = defined('STORAGE_PATH') ? STORAGE_PATH : (defined('ROOT_PATH') ? ROOT_PATH . 'storage/' : '');

        return $base . 'cache' . DIRECTORY_SEPARATOR . 'route' . DIRECTORY_SEPARATOR . 'manifest.cache';
    }
}
