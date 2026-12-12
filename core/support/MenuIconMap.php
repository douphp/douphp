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

namespace Dou\Core\Support;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 模块 / 菜单 slug → Bootstrap Icons 类名映射。
 *
 * 后台侧栏与前台 / 小程序会员中心动态菜单共用同一张表。
 */
class MenuIconMap
{
    /** @var string */
    const DEFAULT_ICON = 'bi-grid';

    /**
     * slug => bi-* 类名（与 bootstrap-icons.css / 小程序 iconfont.wxss 对应）。
     *
     * @var array<string, string>
     */
    private static $map = array(
        '_default' => 'bi-grid',
        'home' => 'bi-house',
        'setting' => 'bi-gear',
        'nav' => 'bi-diagram-3',
        'show' => 'bi-pie-chart',
        'page' => 'bi-filter-square',
        'product-cat' => 'bi-hdd-stack',
        'product' => 'bi-grid-3x3-gap',
        'article-cat' => 'bi-grid-1x2',
        'article' => 'bi-list',
        'ai' => 'bi-anthropic',
        'aigc' => 'bi-stars',
        'doc-cat' => 'bi-window-dock',
        'doc' => 'bi-filetype-doc',
        'manager' => 'bi-person-gear',
        'manager-log' => 'bi-grip-vertical',
        'backup' => 'bi-database-gear',
        'link' => 'bi-link',
        'guestbook' => 'bi-marker-tip',
        'health' => 'bi-heart-pulse',
        'user' => 'bi-people',
        'book' => 'bi-journal-bookmark',
        'order' => 'bi-bag',
        'plugin' => 'bi-plugin',
        'menu-page' => 'bi-hammer',
        'theme' => 'bi-palette',
        'cases-cat' => 'bi-x-diamond',
        'cases' => 'bi-hammer',
        'case-cat' => 'bi-x-diamond',
        'case' => 'bi-hammer',
        'download-cat' => 'bi-file-arrow-down',
        'download' => 'bi-file-earmark-arrow-down',
        'miniprogram' => 'bi-wechat',
        'weixin' => 'bi-wechat',
        'chat' => 'bi-robot',
        'work' => 'bi-person-workspace',
        'faq' => 'bi-question-square',
        'team' => 'bi-microsoft-teams',
        'aftersale' => 'bi-speedometer',
        'coupon' => 'bi-cash-coin',
        'tag' => 'bi-hand-thumbs-up',
        'vote' => 'bi-mouse2',
        'comment' => 'bi-chat-left-quote',
        'certificate' => 'bi-layers',
        'service' => 'bi-radar',
        'job' => 'bi-suit-club',
        'partner' => 'bi-lightbulb',
        'support' => 'bi-key',
        'attribute' => 'bi-info',
        'solution' => 'bi-disc',
        'language' => 'bi-globe',
        'sms' => 'bi-phone-vibrate',
        'data' => 'bi-grip-vertical',
        'video' => 'bi-play-circle',
        'form' => 'bi-file-medical',
        'landing' => 'bi-box-arrow-in-right',
        'consultation' => 'bi-keyboard',
        'professional' => 'bi-plus-square',
        'course' => 'bi-mortarboard',
        'gallery' => 'bi-images',
        'onepic' => 'bi-file-image',
        'sn' => 'bi-123',
        'dh' => 'bi-bag-plus',
        'store' => 'bi-shop',
        'quotation' => 'bi-send-dash-fill',
        'equipment' => 'bi-wrench-adjustable-circle',
        'item' => 'bi-view-list',
        'favorites' => 'bi-bookmark-plus',
        'brand' => 'bi-lightbulb',
        'distribution' => 'bi-cup-hot',
        'vip' => 'bi-gem',
        'share' => 'bi-share',
        'money' => 'bi-wallet',
        'email' => 'bi-envelope',
        'dedetodouphp' => 'bi-egg-fill',
        'point' => 'bi-dice-1',
        'withdraw' => 'bi-cash',
        'area' => 'bi-pin-map',
        'excel' => 'bi-file-earmark-excel',
        'open' => 'bi-box-arrow-up-right',
    );

    /**
     * 按菜单 slug 解析 Bootstrap Icons 类名。
     *
     * @param string $slug 模块名或菜单键（如 product、product-cat、menu-page）
     * @return string bi-* 类名
     */
    public static function resolve($slug)
    {
        $slug = trim((string) $slug);
        if ($slug === '') {
            return self::DEFAULT_ICON;
        }
        if (isset(self::$map[$slug])) {
            return self::$map[$slug];
        }

        return self::DEFAULT_ICON;
    }

    /**
     * 返回完整 slug → bi-* 映射（供模板静态项与校验脚本使用）。
     *
     * @return array<string, string>
     */
    public static function all()
    {
        return self::$map;
    }
}
