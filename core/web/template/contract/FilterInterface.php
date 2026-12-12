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

namespace Dou\Core\Web\Template\Contract;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 修饰器契约：变量修饰器（|truncate、|escape、|date_format 等）在运行期被调用。
 *
 * 修饰器接收待处理值作为首参，其余为模板中冒号分隔的参数；返回处理后的值。
 * 标准修饰器集中在 {@see \Dou\Core\Web\Template\Filter\StandardFilters}，
 * 通过 {@see \Dou\Core\Web\Template\FilterRegistry} 注册名称到 callable 的映射。
 */
interface FilterInterface
{
    /**
     * 应用修饰器。
     *
     * @param mixed $value 待处理的值
     * @param array $args 冒号分隔的附加参数（已按运行期求值）
     * @return mixed
     */
    public function apply($value, array $args);
}
