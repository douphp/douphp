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

namespace Dou\Core\Foundation\Module;

use Dou\Core\Foundation\Configuration\Config;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 内容类型注册表（极薄）。
 *
 * 遍历已安装内容模块（module.column_module + module.single_module），经
 * {@see ModuleModelResolver} 解析为 Model 类，再按各 Model 的
 * moduleSchema()['export'][channel] 声明筛出某导出通道的类清单。
 *
 * 通道默认值：sitemap / llms 默认 false（需 Model 显式开通）。未声明 moduleSchema 的
 * 模块（如多数系统型 single 模块）自然落入默认值，被排除于 sitemap / llms。
 *
 * 返回 class-string 清单，调用方再用 Cls::moduleSchema() 读元数据、
 * Cls::listForExport() / Cls::categoriesForExport() 取数。
 */
class ContentTypeRegistry
{
    /** @var ModuleModelResolver */
    private $resolver;

    /** @var array<string, bool> 通道未声明时的默认归属 */
    private $defaults = array(
        'sitemap' => false,
        'llms' => false,
    );

    /**
     * @param ModuleModelResolver $resolver 模块名 → Model FQCN
     */
    public function __construct(ModuleModelResolver $resolver)
    {
        $this->resolver = $resolver;
    }

    /**
     * 已安装内容模块（column + single，按配置顺序）解析出的 Model 类清单。
     *
     * @return array<int, string>
     */
    public function all()
    {
        $modules = array_merge(
            (array) Config::get('module.column_module', array()),
            (array) Config::get('module.single_module', array())
        );

        $classes = array();
        foreach ($modules as $module) {
            $cls = $this->resolver->modelClassFor($module);
            if ($cls !== null) {
                $classes[] = $cls;
            }
        }

        return $classes;
    }

    /**
     * @return array<int, string>
     */
    public function forSitemap()
    {
        return $this->filterByChannel('sitemap');
    }

    /**
     * @return array<int, string>
     */
    public function forLlms()
    {
        return $this->filterByChannel('llms');
    }

    /**
     * 按导出通道筛选 Model 类清单。
     *
     * @param string $channel sitemap / llms
     * @return array<int, string>
     */
    private function filterByChannel($channel)
    {
        $default = isset($this->defaults[$channel]) ? $this->defaults[$channel] : false;

        $out = array();
        foreach ($this->all() as $cls) {
            if (!method_exists($cls, 'moduleSchema')) {
                if ($default) {
                    $out[] = $cls;
                }
                continue;
            }

            $schema = $cls::moduleSchema();
            $value = isset($schema['export'][$channel]) ? $schema['export'][$channel] : $default;
            if (!empty($value)) {
                $out[] = $cls;
            }
        }

        return $out;
    }
}
