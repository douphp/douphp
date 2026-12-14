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

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 字段能力注册表：模块字段的多语言控件类型与 AI 生成能力。
 *
 * 声明文件位于 admin/field/<模块>.php（纯 return 的 module => field => array(lang, ai)），
 * 随模块安装 / 卸载生命周期（installed 清单 file_list 维护本文件），由 {@see self::map()}
 * 首次访问时装配并做请求内缓存。语言能力与 AI 能力共用同一份声明，避免多处漂移。
 */
class FieldRegistry
{
    const LANG_TEXT = 'text';
    const LANG_TEXTAREA = 'textarea';
    const LANG_EDITOR = 'editor';
    const LANG_IMAGE = 'image';
    const LANG_SLOTS = 'slots';

    const AI_TEXT = 'text';
    const AI_CONTENT = 'content';
    const AI_IMAGE = 'image';

    /** @var array|null module => field => array('lang' => string, 'ai' => string) */
    private static $map = null;

    /**
     * 装配全部模块声明文件。
     *
     * @return array module => field => array('lang' => string, 'ai' => string)
     */
    private static function map()
    {
        if (self::$map !== null) {
            return self::$map;
        }

        self::$map = array();
        foreach ((array) glob(ADMIN_PATH . 'field/*.php') as $file) {
            $declared = include $file;
            if (!is_array($declared)) {
                continue;
            }
            foreach ($declared as $module => $fields) {
                if (!is_array($fields)) {
                    continue;
                }
                $normalized = array();
                foreach ($fields as $field => $spec) {
                    $spec = is_array($spec) ? $spec : array();
                    $normalized[$field] = array(
                        'lang' => !empty($spec['lang']) ? (string) $spec['lang'] : '',
                        'ai' => !empty($spec['ai']) ? (string) $spec['ai'] : '',
                    );
                }
                // 同 module 可被多个声明文件追加字段（如第三方模块扩展已有模块），同名字段以后者为准
                self::$map[$module] = isset(self::$map[$module])
                    ? array_merge(self::$map[$module], $normalized)
                    : $normalized;
            }
        }

        return self::$map;
    }

    /**
     * 模块全部字段的能力声明。
     *
     * @param string $module
     * @return array field => array('lang' => string, 'ai' => string)
     */
    public static function fields($module)
    {
        $map = self::map();
        $module = (string) $module;

        return isset($map[$module]) ? $map[$module] : array();
    }

    /**
     * 多语言控件类型。
     *
     * @param string $module
     * @param string $field
     * @return string '' 表示不翻译
     */
    public static function lang($module, $field)
    {
        $map = self::map();
        $module = (string) $module;
        $field = (string) $field;

        return isset($map[$module][$field]['lang']) ? $map[$module][$field]['lang'] : '';
    }

    /**
     * AI 生成能力类型。
     *
     * @param string $module
     * @param string $field
     * @return string '' 表示不参与 AI 生成
     */
    public static function ai($module, $field)
    {
        $map = self::map();
        $module = (string) $module;
        $field = (string) $field;

        return isset($map[$module][$field]['ai']) ? $map[$module][$field]['ai'] : '';
    }

    /**
     * 字段是否支持多语言。
     *
     * @param string $module
     * @param string $field
     * @return bool
     */
    public static function hasLang($module, $field)
    {
        return self::lang($module, $field) !== '';
    }

    /**
     * 字段是否参与 AI 生成。
     *
     * @param string $module
     * @param string $field
     * @return bool
     */
    public static function hasAi($module, $field)
    {
        return self::ai($module, $field) !== '';
    }

    /**
     * 是否已知模块。
     *
     * @param string $module
     * @return bool
     */
    public static function exists($module)
    {
        $map = self::map();

        return isset($map[(string) $module]);
    }
}
