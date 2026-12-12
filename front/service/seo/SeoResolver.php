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

namespace Dou\Front\Service\Seo;

use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\BaseService;
use Dou\Core\Support\Util;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台 SEO 元信息解析。
 *
 * 统一承载页面 <head> 三要素：title / keywords / description。
 *
 * 拼接规则（pageTitle）：
 * - 详情/分类：title + 分类名 + 模块名 + site_name + " - Powered by DouPHP"
 * - 列表：模块名 + site_name + 后缀
 * - 单页：title + site_name + 后缀
 * - 首页：site_title + 后缀
 * 后缀在 Config::get('app.licensed') 为真时不输出。
 *
 * keywords / description：传空 / null 时回退到 site.site_keywords / site.site_description。
 */
class SeoResolver extends BaseService
{
    /**
     */
    public function __construct()
    {
    }

    /**
     * 统一页面标题。覆盖原 home / category / detail / page / module 五种形态。
     *
     * - pageTitle()                                     站点首页（site_title + 后缀）
     * - pageTitle('article_category', $catId)           分类列表
     * - pageTitle('article_category', $catId, $title)   分类下详情
     * - pageTitle('page', '', $name)                    page 模块单页
     * - pageTitle('vote', '', $name)                    模块 + 动态标题
     * - pageTitle('user', 'user_login')                 模块 + sub lang key
     * - pageTitle('user', 'user_login', $name)          模块 + sub + 动态标题
     *
     * @param string $module 模块名 / 分类表名（article_category / product_category 等）/ 'page'
     * @param string|int $class 分类 id 或 sub lang key
     * @param string $title 动态标题 / 内容 title
     * @param array $archive 归档参数（{@see \Dou\Core\Support\Util::parseArchive()}）；非空时输出「站点首页标题 - 2026年01月」并忽略 module/class/title
     * @return string
     */
    public function pageTitle($module = '', $class = '', $title = '', array $archive = array())
    {
        if ($archive) {
            return $this->build() . ' - ' . Util::archiveLabel($archive);
        }

        return $this->build($module, $class, $title);
    }

    /**
     * SEO keywords：传空 / null 时回退到 site.site_keywords。
     *
     * @param string|null $value 行字段或分类字段值；空字符串 / null 触发回退
     * @param array $archive 归档参数；非空时在基线 keywords 后追加「 2026年01月」
     * @return string
     */
    public function keywords($value = null, array $archive = array())
    {
        $v = is_string($value) ? trim($value) : '';
        $base = $v !== '' ? $v : (string) Config::get('site.site_keywords', '');

        if ($archive) {
            return $base . ' ' . Util::archiveLabel($archive);
        }

        return $base;
    }

    /**
     * SEO description：传空 / null 时回退到 site.site_description。
     *
     * @param string|null $value 行字段或分类字段值；空字符串 / null 触发回退
     * @param array $archive 归档参数；非空时追加「 - 2026年01月的{模块名}」
     * @param string $module 归档描述的模块名（取 lang 名词，如 video → 视频中心）
     * @return string
     */
    public function description($value = null, array $archive = array(), $module = '')
    {
        $v = is_string($value) ? trim($value) : '';
        $base = $v !== '' ? $v : (string) Config::get('site.site_description', '');

        if ($archive) {
            return $base . ' - ' . Util::archiveLabel($archive) . '的' . lang($module);
        }

        return $base;
    }

    /**
     * 当前页面的 canonical 地址（不含 QueryString）。
     *
     * 只输出伪静态路径：伪静态关闭（入口为 index.php?route=...）或请求落在 index.php 上时
     * 无法界定唯一规范路径，返回空串由模板跳过输出，避免把全站 canonical 指向同一地址。
     *
     * 末尾斜杠只在站点首页（含语言首页）保留，其余页面统一去斜杠，
     * 保证 /news 与 /news/ 这类同页双地址只对应一个 canonical。
     *
     * @return string
     */
    public function canonical()
    {
        if (!Config::get('site.rewrite', false)) {
            return '';
        }

        $path = (string) request()->path();
        if ($path === '' || strpos($path, 'index.php') !== false) {
            return '';
        }

        $basePath = rtrim((string) parse_url(ROOT_URL, PHP_URL_PATH), '/');
        if ($basePath !== '' && strpos($path . '/', $basePath . '/') === 0) {
            $path = substr($path, strlen($basePath));
        }

        // 末尾斜杠只保留在站点首页（含语言首页）上，其余页面统一去斜杠
        $homePath = (string) parse_url((string) Config::get('site.home_url', ROOT_URL), PHP_URL_PATH);
        if ($homePath === '') {
            $homePath = '/';
        } elseif ($basePath !== '' && strpos($homePath, $basePath) === 0) {
            $homePath = substr($homePath, strlen($basePath));
        }

        $relative = rtrim($path, '/');
        if ($relative === '' || $relative === rtrim($homePath, '/')) {
            $relative = '/' . ltrim($homePath, '/');
        }

        $domain = (string) Config::get('site.domain', '');
        $domain = $domain !== '' ? $domain : ROOT_URL;

        return rtrim($domain, '/') . $relative;
    }

    /**
     * @param string $module
     * @param string|int $class
     * @param string $title
     * @return string
     */
    private function build($module = '', $class = '', $title = '')
    {
        $titles = '';
        $catName = '';
        $main = '';

        if ($module == 'page') {
            $titles = $title . ' | ';
        } elseif ($module) {
            if ($module != 'item' && $module != 'item_category') {
                $main = (lang($module)) . ' | ';
            }

            if ($class) {
                if (is_numeric($class)) {
                    $catName = DB::table($module)->where('id', intval($class))->value('name');
                } else {
                    $catName = lang($class);
                }
                if (locale()->isActive()) {
                    $catName = language()->langValue($catName, $module, $class, 'name');
                }
                $catName = $catName . ' | ';
            }

            if ($title) {
                $title = $title . ' | ';
            }

            $titles = $title . $catName . $main;
        }

        $powerTitle = Config::get('app.licensed', false)
            ? ''
            : ' - ' . Util::fromCharCodes(array(0x50, 0x6f, 0x77, 0x65, 0x72, 0x65, 0x64, 0x20, 0x62, 0x79)) . ' DouPHP';

        return ($titles ? $titles . Config::get('site.site_name', '') : Config::get('site.site_title', '')) . $powerTitle;
    }
}
