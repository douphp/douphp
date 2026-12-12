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

namespace Dou\Core\Filesystem\Contracts;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 文件系统驱动契约。
 *
 * 所有 path 都是「相对磁盘 root」。驱动实现负责把相对路径映射到具体后端。
 */
interface FilesystemAdapter
{
    /**
     * 读取文件内容。
     *
     * @param string $path
     * @return string|false
     */
    public function read($path);

    /**
     * 写入文件内容。
     *
     * @param string $path
     * @param string $contents
     * @return bool
     */
    public function write($path, $contents);

    /**
     * 删除文件。
     *
     * @param string $path
     * @return bool
     */
    public function delete($path);

    /**
     * 文件是否存在。
     *
     * @param string $path
     * @return bool
     */
    public function has($path);

    /**
     * 复制文件。
     *
     * @param string $from
     * @param string $to
     * @return bool
     */
    public function copy($from, $to);

    /**
     * 移动 / 重命名。
     *
     * @param string $from
     * @param string $to
     * @return bool
     */
    public function move($from, $to);

    /**
     * 文件大小。
     *
     * @param string $path
     * @return int|false
     */
    public function size($path);

    /**
     * 最近修改时间。
     *
     * @param string $path
     * @return int|false
     */
    public function lastModified($path);

    /**
     * 列出目录内容（返回相对路径的字符串数组）。
     *
     * @param string $directory
     * @param bool $recursive
     * @return array
     */
    public function listContents($directory, $recursive = false);

    /**
     * 创建目录。
     *
     * @param string $directory
     * @return bool
     */
    public function createDirectory($directory);

    /**
     * 删除目录（含全部内容）。
     *
     * @param string $directory
     * @return bool
     */
    public function deleteDirectory($directory);

    /**
     * 对外可访问 URL（本地驱动 ROOT_URL+path；云驱动 CDN/签名）。
     *
     * @param string $path
     * @return string
     */
    public function publicUrl($path);

    /**
     * 绝对路径（本地驱动 ROOT_PATH+path；云驱动可不实现/抛错）。
     *
     * @param string $path
     * @return string
     */
    public function absolutePath($path);
}
