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

namespace Dou\Front\Model\Concerns;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 输出业务附件的公开链接。
 */
trait HasFileLink
{
    /**
     * 优先使用外链，保留模块原有公开字段。
     *
     * @return array 模型展示数据
     */
    public function toArray()
    {
        $data = parent::toArray();
        if (!array_key_exists('remote_url', $data)) {
            return $data;
        }

        $key = $this->getTable() === 'download' ? 'download_link' : 'file';
        $remote = trim((string) $data['remote_url']);
        $url = $remote === '' ? (isset($data['file']) ? $data['file'] : '') : self::publicFileAddress($remote);
        unset($data['remote_url'], $data['file']);
        $data[$key] = $url;

        return $data;
    }

    /**
     * 兼容旧站相对地址。
     *
     * @param string $url 文件地址
     * @return string 可公开的地址
     */
    private static function publicFileAddress($url)
    {
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (strpos($url, '//') === 0) {
            return (string) parse_url(ROOT_URL, PHP_URL_SCHEME) . ':' . $url;
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
            return '';
        }
        if ($url[0] === '/') {
            return preg_replace('#^(https?://[^/]+).*$#i', '$1', ROOT_URL) . $url;
        }

        return ROOT_URL . $url;
    }
}
