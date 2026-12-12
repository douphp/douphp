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

namespace Dou\Core\Facade;

use Dou\Core\Foundation\Facade\StaticFacade;
use Dou\Core\Service\Attachment\AttachmentService;
use Dou\Core\Service\Attachment\AttachmentUploadOptions;
use Dou\Core\Web\Http\UploadedFile;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * Attachment 静态门面：底层为 {@see AttachmentService} 容器单例。
 *
 * 与 helper `attachment()` 等价。
 *
 * @method static string|false store(string $module, $itemId, UploadedFile $file, string $type = 'main', AttachmentUploadOptions $options = null)
 * @method static string reserve(string $module, UploadedFile $file = null, string $identityKind = '', int $identityId = 0, string $type = 'main', AttachmentUploadOptions $options = null)
 * @method static int adopt(string $module, string $number, $itemId, string $identityKind = '', int $identityId = 0)
 * @method static int release(string $module, string $number, string $identityKind = '', int $identityId = 0)
 * @method static string|false storeToDirectory(UploadedFile $file, string $disk, string $directory = '', string $basename = '', string $type = 'main', AttachmentUploadOptions $options = null)
 * @method static string storeContentImages(string $module, $itemId, string $content, string $type = 'content', string $folder = '', AttachmentUploadOptions $options = null)
 * @method static string|false storeFromUrl(string $module, $itemId, string $remoteUrl, string $type = 'content', string $folder = '', string $customFilename = '', AttachmentUploadOptions $options = null, string $outputFormat = 'path')
 * @method static bool delete(string $number)
 * @method static bool renameStoredFile(string $number, string $newBasename)
 * @method static bool moveStoredFileToDirectory(string $number, string $newDirRelative)
 * @method static string url(string $number, bool $thumb = false)
 * @method static array urlBatch($numbers, bool $thumb = false)
 * @method static string cacheTag($fileUpdateTime = '')
 * @method static array|string gallery(string $module, $itemId, string $type, bool $arrayMode = false)
 * @method static array|string galleryByDraft(string $module, string $draftToken, string $identityKind, int $identityId, string $type, bool $arrayMode = false)
 * @method static string galleryFirst(string $module, $itemId)
 * @method static array galleryFirstMap(string $module, array $ids)
 * @method static array|string attachList(string $module, $itemId, string $type, bool $arrayMode = false)
 * @method static array|string attachListByDraft(string $module, string $draftToken, string $identityKind, int $identityId, string $type, bool $arrayMode = false)
 * @method static mixed repository()
 */
class Attachment extends StaticFacade
{
    /**
     * 容器中以 AttachmentService FQCN 为 key 注册。
     *
     * @return string
     */
    protected static function getAccessor()
    {
        return AttachmentService::class;
    }
}
