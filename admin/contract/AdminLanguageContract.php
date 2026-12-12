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

namespace Dou\Admin\Contract;

use Dou\Core\Contract\LanguageContract;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台扩展语言能力契约。
 *
 * 后台容器以本契约解析 language()；模块缺失或 features.language 关闭时仍由
 * {@see \Dou\Core\Service\Noop\NullLanguageService} 提供 no-op 兜底，避免业务调用面判空。
 */
interface AdminLanguageContract extends LanguageContract
{
    /**
     * 后台多语言按钮渲染数据：按字段 + 语言包枚举生成 a 标签列表。
     *
     * @param string $module
     * @param string|int $itemId
     * @param string $fieldList 逗号分隔字段名
     * @return array|bool
     */
    public function buildLangButtons($module, $itemId = '', $fieldList = '', array $options = array());

    /**
     * 构建语言列表（用于设置页 Tab、语言管理「设置」切换项）。
     *
     * @param string $curLanguagePack 当前语言包标识；命中时该项 cur=true
     * @return array 形如 [{name, language_pack, cur}]；features.language 关闭时为空数组
     */
    public function buildLangList($curLanguagePack = '');
}
