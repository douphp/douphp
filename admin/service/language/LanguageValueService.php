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

namespace Dou\Admin\Service\Language;

use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Service\Admin\AdminLogAction;
use Dou\Core\Service\Attachment\AttachmentUploadOptions;
use Dou\Core\Service\Attachment\LanguagePath;
use Dou\Core\Service\BaseService;
use Dou\Core\Service\Content\MarkdownRenderer;
use Dou\Core\Support\Check;
use Dou\Core\Web\Http\UploadedFile;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台多语言字段 AJAX 业务服务
 */
class LanguageValueService extends BaseService
{
    /** @var MarkdownRenderer */
    private $markdown;

    /**
     * @param MarkdownRenderer $markdown
         */
    public function __construct(
        MarkdownRenderer $markdown
    ) {
        $this->markdown = $markdown;
    }

    /**
     * 存储一项多语言字段。
     *
     * @param array $data 来自 LanguageValueFormRequest::validated()
     * @return array { action: 'add'|'edit', id: string }
     * @throws DomainException 当上传或表单字段不合法时抛出
     */
    public function saveValue(array $data)
    {
        $languagePack = Check::languagePack($data['language_pack']) ? $data['language_pack'] : '';
        $module = Check::basicString($data['module']) ? $data['module'] : '';
        $itemId = Check::number($data['item_id']) ? $data['item_id'] : '';
        $field = Check::basicString($data['field']) ? $data['field'] : '';
        $type = Check::letter($data['type']) ? $data['type'] : '';
        if ($languagePack === '' || $module === '' || $itemId === '' || $field === '' || $type === '') {
            throw new DomainException(lang('illegal'));
        }

        $languageOptions = LanguagePath::normalize($languagePack);
        if ($type === 'file' || $type === 'image') {
            $value = attachment()->store($module, $itemId, UploadedFile::fromGlobals('value'), 'main', AttachmentUploadOptions::create()->withBusinessField('value')->withLanguagePack($languageOptions)->withUploader('admin', (int) auth('admin')->id()));
        } elseif ($type === 'checkbox') {
            $checked = isset($data['value']) && is_array($data['value']) ? array_values(array_filter($data['value'], 'is_scalar')) : array();
            $value = empty($checked) ? '' : json_encode(array_map('strval', $checked), JSON_UNESCAPED_UNICODE);
        } else {
            $value = isset($data['value']) ? (string) $data['value'] : '';
        }
        if ($value === '' || $value === null) {
            throw new DomainException(lang('language_empty'));
        }
        if ($type === 'content') {
            $value = $this->markdown->toStore($value);
        }

        if ($type === 'content' && !empty($data['content_remote_image_local'])) {
            $value = attachment()->storeContentImages($module, $itemId, $value, 'content', '', AttachmentUploadOptions::create()->withLanguagePack($languageOptions)->withUploader('admin', (int) auth('admin')->id()));
        }

        $haveValue = DB::table('language_value')
            ->where('language_pack', $languagePack)
            ->where('module', $module)
            ->where('item_id', $itemId)
            ->where('field', $field)
            ->order('id DESC')
            ->value('value');

        $rawInput = isset($data['value'])
            ? (is_array($data['value']) ? json_encode($data['value'], JSON_UNESCAPED_UNICODE) : (string) $data['value'])
            : '';
        if ($haveValue) {
            DB::table('language_value')
                ->where('language_pack', $languagePack)
                ->where('module', $module)
                ->where('item_id', $itemId)
                ->where('field', $field)
                ->data(array('value' => $value, 'type' => $type))
                ->update();
            audit()->writeAdminLog((int) auth('admin')->id(), AdminLogAction::UPDATE, 1, (string) $rawInput);
            $action = 'edit';
        } else {
            DB::table('language_value')->insert(array(
                'language_pack' => $languagePack,
                'module' => $module,
                'item_id' => $itemId,
                'field' => $field,
                'value' => $value,
                'type' => $type,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            audit()->writeAdminLog((int) auth('admin')->id(), AdminLogAction::CREATE, 1, (string) $rawInput);
            $action = 'add';
        }

        return array(
            'action' => $action,
            'id' => $languagePack . '_' . $field,
        );
    }

    /**
     * 读取一项多语言字段。
     *
     * @param array $data 形如 ['language_pack','module','item_id','field','type']
     * @return array { paid_use: bool, value: string }
     * @throws DomainException 当字段不合法时抛出
     */
    public function buildValueData(array $data)
    {
        $languagePack = Check::languagePack($data['language_pack']) ? $data['language_pack'] : '';
        $module = Check::basicString($data['module']) ? $data['module'] : '';
        $itemId = Check::number($data['item_id']) ? $data['item_id'] : '';
        $field = Check::basicString($data['field']) ? $data['field'] : '';
        $type = Check::letter($data['type']) ? $data['type'] : '';
        if ($languagePack === '' || $module === '' || $itemId === '' || $field === '' || $type === '') {
            throw new DomainException(lang('illegal'));
        }

        $value = DB::table('language_value')
            ->where('language_pack', $languagePack)
            ->where('module', $module)
            ->where('item_id', $itemId)
            ->where('field', $field)
            ->order('id DESC')
            ->value('value');
        if ($type === 'checkbox') {
            $decoded = $value !== '' ? json_decode((string) $value, true) : array();
            $value = is_array($decoded) ? array_values($decoded) : array();
        } elseif ($type === 'file' || $type === 'image' || $field === 'file' || $field === 'image' || $field === 'show_img') {
            $value = attachment()->url($value);
        }
        if ($type === 'content') {
            $value = $this->markdown->toHtml($value);
        }

        return array(
            'paid_use' => ($module === 'item') && Config::get('param.item_paid_use'),
            'value' => $value ? $value : '',
        );
    }
}
