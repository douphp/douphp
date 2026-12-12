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

namespace Dou\Core\Web\Template;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 修饰器注册表：名称 → callable。运行期由 {@see RenderContext::filter()} 按名分发。
 *
 * 标准修饰器集中在 {@see \Dou\Core\Web\Template\Filter\StandardFilters}。
 */
class FilterRegistry
{
    /** @var callable[] */
    private $filters = array();

    /**
     * 注册一个修饰器。
     *
     * @param string $name 修饰器名（如 'truncate'、'date_format'）
     * @param callable $callable 形如 function ($value, $arg1, ...) { ... }
     * @return void
     */
    public function register($name, $callable)
    {
        $this->filters[(string) $name] = $callable;
    }

    /**
     * 是否已注册该修饰器。
     *
     * @param string $name
     * @return bool
     */
    public function has($name)
    {
        return isset($this->filters[(string) $name]);
    }

    /**
     * 取修饰器 callable。
     *
     * @param string $name
     * @return callable|null
     */
    public function get($name)
    {
        return isset($this->filters[(string) $name]) ? $this->filters[(string) $name] : null;
    }
}
