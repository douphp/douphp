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

namespace Dou\Admin\Service\Field;

use Dou\Core\Service\BaseService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 字段操作区按钮：多语言语言包按钮 + AI 触发钮。
 *
 * 语言按钮由 language 模块提供（缺失时跳过），AI 触发钮由 ai 模块提供（缺失时跳过），
 * 本服务只负责按 {@see FieldRegistry} 声明把两类按钮合并到同一字段键下。
 */
class FieldActionService extends BaseService
{
    /**
     * 构造某模块表单的字段操作区。
     *
     * @param string $module 模块逻辑名
     * @param int|string $itemId
     * @return array {btn_field: array, lang_drafts: array}
     */
    public function build($module, $itemId = 0)
    {
        $module = (string) $module;
        $itemId = (int) $itemId;
        $fields = FieldRegistry::fields($module);

        $buttons = array();
        foreach (array_keys($fields) as $field) {
            $buttons[$field] = '';
        }
        $drafts = array();

        // 语言按钮：language 模块缺失（未安装 / 升级包剔除 / 已卸载）时跳过
        if (class_exists('Dou\\Admin\\Service\\Language\\LanguageDraftService')) {
            $state = app(\Dou\Admin\Service\Language\LanguageDraftService::class)->buildFormState($module, $itemId);
            foreach ((array) $state['lang_buttons'] as $field => $html) {
                if (isset($buttons[$field])) {
                    $buttons[$field] .= $html;
                }
            }
            $drafts = isset($state['lang_drafts']) ? (array) $state['lang_drafts'] : array();
        }

        // AI 触发钮：ai 模块缺失时跳过
        if (class_exists('Dou\\Admin\\Service\\Ai\\AiToolbarBuilder')) {
            $ai = app(\Dou\Admin\Service\Ai\AiToolbarBuilder::class);
            foreach ($fields as $field => $spec) {
                if ($spec['ai'] === '') {
                    continue;
                }
                $buttons[$field] .= $ai->assistTrigger($field, $spec['ai']);
            }
        }

        return array('btn_field' => $buttons, 'lang_drafts' => $drafts);
    }
}
