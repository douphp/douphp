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

namespace Dou\Admin\Service\File;

use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Service\Attachment\AttachmentPolicy;
use Dou\Core\Service\Attachment\AttachmentRules;
use Dou\Core\Service\Attachment\AttachmentUploadOptions;
use Dou\Core\Service\Attachment\LanguagePath;
use Dou\Core\Service\System\TempCleanupService;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\UploadedFile;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 接收后台通用附件分片并登记完整文件。
 */
class AttachmentChunkService
{
    /** @var int 后台附件上限，兼容 32 位 PHP */
    const MAX_KB = 2097151;

    /** @var string 单文件字段与正文媒体沿用的格式 */
    const SINGLE_EXTENSIONS = 'zip,rar,pdf,xls,xlsx,doc,docx,wmv,avi,mp4,flv,mp3';

    /**
     * 计算扣除请求表单开销后的分片大小。
     *
     * @return int 分片字节数
     */
    public static function chunkBytes()
    {
        $kb = UploadedFile::phpUploadMaxKb();

        return $kb > 0 ? min(1024, max(0, $kb - 8)) * 1024 : 1048576;
    }

    /**
     * 校验并持久化一片，可重试同一上传。
     *
     * @param Request $request 上传请求
     * @param string $module 业务模块
     * @param string $type 附件用途
     * @param int $itemId 记录编号
     * @param string $token 草稿令牌
     * @param int $adminId 管理员编号
     * @return array|null 完整附件或等待下一片
     */
    public function receive(Request $request, $module, $type, $itemId, $token, $adminId)
    {
        $upload = $request->post('upload_id', '');
        $name = $request->post('original_name', '');
        $totalRaw = $request->post('total_bytes', '');
        $partRaw = $request->post('part_index', '');
        $extensions = $request->post('extensions', '');
        if (!is_string($upload) || !preg_match('/^[a-f0-9]{32}$/D', $upload)
            || !is_string($name) || strlen($name) > 255 || preg_match('#[\x00-\x1f/\\\\]#', $name)
            || !is_string($extensions)
            || !is_scalar($totalRaw) || !preg_match('/^[0-9]{1,10}$/D', (string) $totalRaw)
            || !is_scalar($partRaw) || !preg_match('/^[0-9]{1,7}$/D', (string) $partRaw)) {
            throw new DomainException(lang('illegal'));
        }

        $platformKb = max(1, min(self::MAX_KB, (int) Config::get('filesystems.admin_attach_max_kb', self::MAX_KB)));
        $requestedKb = $request->integer('max_size', 0);
        $maxKb = $requestedKb > 0 ? min($platformKb, $requestedKb) : $platformKb;
        $baseline = in_array($type, array('single', 'content'), true) ? self::SINGLE_EXTENSIONS : AttachmentRules::baselineExtensions('attach');
        $allow = $baseline;
        if (trim($extensions) !== '') {
            $allowed = array_map('trim', explode(',', strtolower($baseline)));
            $requested = array_map('trim', explode(',', strtolower($extensions)));
            $allow = implode(',', array_intersect($allowed, $requested));
            if ($allow === '') {
                throw new DomainException(lang('illegal'));
            }
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!preg_match('/^[a-z0-9]+$/D', $ext) || !AttachmentPolicy::extensionAllowed($ext, $allow)) {
            throw new DomainException(lang('file_support') . $allow . lang('file_support_no') . $ext);
        }
        if ($totalRaw <= 0 || $totalRaw > $maxKb * 1024) {
            throw new DomainException(UploadedFile::formatFileOutSize($maxKb));
        }

        $partBytes = self::chunkBytes();
        $total = (int) $totalRaw;
        $index = (int) $partRaw;
        $parts = $partBytes > 0 ? (int) ceil($total / $partBytes) : 0;
        $part = $request->file('attachment_part');
        if ($index >= $parts || !$part instanceof UploadedFile || !$part->isValid()
            || $part->getSize() !== min($partBytes, $total - $index * $partBytes)) {
            throw new DomainException(lang('attachment_chunk_failed'));
        }

        $dir = STORAGE_PATH . 'tmp/attachment-upload/';
        if (!TempCleanupService::holdUsageLock()
            || (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir))
            || strcasecmp(str_replace(chr(92), '/', (string) realpath($dir)), rtrim($dir, '/')) !== 0) {
            throw new DomainException(lang('attachment_chunk_failed'));
        }
        $scope = array($adminId, $module, $type, $itemId, $token, $upload, $name, $total, $partBytes);
        $languagePack = $type === 'content' ? LanguagePath::normalize((string) $request->post('language_pack', '')) : '';
        if ($languagePack !== '') {
            $scope[] = $languagePack;
        }
        // 自定义限制参与分片键，避免合并不同策略的请求，默认策略沿用已有分片键。
        if ($maxKb !== $platformKb || $allow !== $baseline) {
            $scope[] = $maxKb;
            $scope[] = $allow;
        }
        $id = hash('sha256', json_encode($scope));
        $base = $dir . $id;
        $lock = @fopen($base . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) {
            if ($lock) {
                fclose($lock);
            }
            throw new DomainException(lang('attachment_chunk_failed'));
        }

        try {
            touch($base . '.lock');
            $subdir = $type;
            $draft = $type === 'single' || $itemId <= 0;
            $row = DB::table('file')->where('module', $module)->where('type', $type)
                ->where('file', 'LIKE', '%/' . $subdir . '/' . $id . '.' . $ext)->find();
            if ($row) {
                return $row;
            }
            if (!$part->move($dir, $id . '.' . $index . '.part')) {
                throw new DomainException(lang('attachment_chunk_failed'));
            }
            if ($index + 1 < $parts) {
                return null;
            }
            for ($i = 0; $i < $parts; $i++) {
                if (!is_file($base . '.' . $i . '.part')) {
                    throw new DomainException(lang('attachment_chunk_missing'));
                }
            }

            $file = $this->assemble($base, $name, $total, $parts);
            $options = AttachmentUploadOptions::create()->withDirectory($subdir)->withBasename($id)
                ->withAllowExtensions($allow)->withUploadMaxKb($maxKb)->withLanguagePack($languagePack)
                ->withUploader('admin', $adminId);
            try {
                $number = $draft
                    ? attachment()->storeDraft($module, $file, 'admin', $adminId, $token, $type, $options)
                    : attachment()->store($module, $itemId, $file, $type, $options);
                if (!$number) {
                    throw new DomainException(lang('attachment_chunk_failed'));
                }
            } finally {
                if (is_file($base . '.assembled')) {
                    @unlink($base . '.assembled');
                }
            }
            $this->clearParts($dir, $id, $parts);

            return DB::table('file')->where('number', $number)->find();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * 组装完整文件并保留原始名称。
     *
     * @param string $base 分片路径前缀
     * @param string $name 原始文件名
     * @param int $total 预期总字节数
     * @param int $parts 分片数
     * @return UploadedFile 可交给附件服务的文件
     */
    private function assemble($base, $name, $total, $parts)
    {
        $path = $base . '.assembled';
        $output = fopen($path, 'wb');
        if (!$output) {
            throw new DomainException(lang('attachment_chunk_failed'));
        }
        try {
            $bytes = 0;
            for ($i = 0; $i < $parts; $i++) {
                $part = fopen($base . '.' . $i . '.part', 'rb');
                if (!$part) {
                    throw new DomainException(lang('attachment_chunk_missing'));
                }
                $copied = stream_copy_to_stream($part, $output);
                fclose($part);
                if ($copied === false || $copied > $total - $bytes) {
                    throw new DomainException(lang('attachment_chunk_failed'));
                }
                $bytes += $copied;
            }
            if ($bytes !== $total || !fflush($output)) {
                throw new DomainException(lang('attachment_chunk_failed'));
            }
        } finally {
            fclose($output);
        }

        return UploadedFile::fromArray(array('name' => $name, 'tmp_name' => $path, 'size' => $total), false);
    }

    /**
     * 清理已持久化上传的分片。
     *
     * @param string $dir 临时目录
     * @param string $id 上传标识
     * @param int $parts 分片数
     * @return void
     */
    private function clearParts($dir, $id, $parts)
    {
        for ($i = 0; $i < $parts; $i++) {
            $path = $dir . $id . '.' . $i . '.part';
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
