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

namespace Dou\Core\Model\Concerns;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 内容模型通用字段修改器
 */
trait ContentMutators
{
    /**
     * @param mixed $value
     * @return string
     */
    public function setTitleAttribute($value, $data = array(), $writeMode = '')
    {
        return trim((string) $value);
    }

    /**
     * @param mixed $value
     * @return string
     */
    public function setSlugAttribute($value, $data = array(), $writeMode = '')
    {
        return !empty($value) ? trim((string) $value) : '';
    }

    /**
     * @param mixed $value
     * @return string
     */
    public function setDefinedAttribute($value, $data = array(), $writeMode = '')
    {
        return !empty($value) ? str_replace("\r\n", ',', (string) $value) : '';
    }

    /**
     * @param mixed $value
     * @return string
     */
    public function setKeywordsAttribute($value, $data = array(), $writeMode = '')
    {
        return (string) $value;
    }

    /**
     * @param mixed $value
     * @return string
     */
    public function setDescriptionAttribute($value, $data = array(), $writeMode = '')
    {
        return (string) $value;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    public function setSortAttribute($value, $data = array(), $writeMode = '')
    {
        return is_numeric($value) ? (int) $value : '';
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    public function setAddTimeAttribute($value, $data = array(), $writeMode = '')
    {
        if ($value === null || $value === '') {
            return '';
        }

        $time = strtotime((string) $value);
        return $time ? $time : '';
    }

    /**
     * @param mixed $value
     * @return string
     */
    public function setPriceAttribute($value, $data = array(), $writeMode = '')
    {
        return trim((string) $value);
    }

    /**
     * @param mixed $value
     * @return string
     */
    public function setPromotePriceAttribute($value, $data = array(), $writeMode = '')
    {
        return trim((string) $value);
    }
}
