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

namespace Dou\Admin\Service\Show;

use Dou\Admin\Model\Show\Show;
use Dou\Admin\Service\Concerns\SavesLanguageDrafts;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Service\Admin\AdminLogAction;
use Dou\Core\Service\Attachment\AttachmentUploadOptions;
use Dou\Core\Service\BaseService;
use Dou\Core\Support\Arr;
use Dou\Core\Support\Cue;
use Dou\Core\Support\Num;
use Dou\Core\Support\Slots;
use Dou\Core\Web\Http\UploadedFile;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台幻灯（route=show/...）；列表 `buildShowListData`；持久化 `insert`/`update`；删除 `delete`。
 */
class ShowService extends BaseService
{
    use SavesLanguageDrafts;

    /**
     * 列表页数据（右侧表格），与前台 CollectionService::getShowList 展示字段一致。
     *
     * @param string $type
     * @return array list
     */
    public function buildShowListData($type)
    {
        // AR：translatable/casts/prefetchers 接管 langBox 与 image URL
        $rows = Show::listByType($type);
        $show_list = array();

        foreach ($rows as $model) {
            $row = $model->toArray();

            $text = isset($row['text']) ? (string) $row['text'] : '';
            $text_array = $text === ''
                ? array()
                : explode("\n", str_replace(array("\r\n", "\r"), "\n", $text));

            $show_list[] = array(
                'id' => $row['id'],
                'name' => $row['name'],
                'link' => $row['link'],
                'image' => $row['image'],
                'text' => $row['text'],
                'text_array' => $text_array,
                'sort' => $row['sort'],
            );
        }

        return array(
            'list' => $show_list,
        );
    }

    /**
     * 首页左侧新增表单默认值。
     *
     * @return array
     */
    public function buildShowDefaultData()
    {
        return array(
            'id' => 0,
            'name' => '',
            'image' => '',
            'link' => '',
            'text' => '',
            'slots' => '',
            'slot_rows' => array(),
            'content_mode' => 'text',
            'sort' => 50,
        );
    }

    /**
     * 分区文本调用提示：标签 HTML 由代码生成，语言包只保留句式（%s 占位）。
     *
     * @return string
     */
    public function buildSlotsCue()
    {
        return sprintf((string) lang('show_slots_cue'), Cue::copyTag('{$show.slots.' . lang('slots_key') . '}'));
    }

    /**
     * 新增提交（字段来自 ShowFormRequest::validated()）。
     *
     * @param array $data
     * @param string $type pc|miniprogram
     * @return int 新增记录主键（供 Controller 跳转编辑页）
     */
    public function insert(array $data, $type)
    {
        // 内容形式归一：text / slots 互斥，slots 模式下 text 强制清空
        $slots = '';
        $text = (string) Arr::get($data, 'text', '');
        if (Arr::get($data, 'content_mode', 'text') === 'slots') {
            $slots = Slots::fromRows(Arr::get($data, 'slot_key', array()), Arr::get($data, 'slot_value', array()));
            $text = '';
        }
        $data['slots'] = $slots; // 供 languageDraftBegin 过滤译文 key

        $row = array(
            'name' => $data['name'],
            'link' => Arr::get($data, 'link', ''),
            'text' => $text,
            'slots' => $slots,
            'image' => '',
            'sort' => Num::toIntOrZero(Arr::get($data, 'sort', 0)),
            'type' => $type,
        );

        $adminId = (int) auth('admin')->id();
        $file = (isset($_FILES['image']['name']) && $_FILES['image']['name'] != '') ? UploadedFile::fromGlobals('image') : null;
        $image = attachment()->reserve('show', $file, 'admin', $adminId, 'main', $this->uploadOptions($type));
        $row['image'] = $image;
        $languagePlan = $this->languageDraftBegin('show', $data, 0, $adminId);

        try {
            $id = (int) DB::transaction(function () use ($row, $image, $adminId, $languagePlan) {
                $model = Show::create($row);
                if (!$model) {
                    throw new DomainException(lang('operation_failed'));
                }
                $id = (int) $model->getKey();
                if ($id <= 0) {
                    throw new DomainException(lang('operation_failed'));
                }

                $this->languageDraftCommit($languagePlan, $id, $adminId);
                if ($image !== '' && attachment()->adopt('show', $image, $id, 'admin', $adminId) < 1) {
                    throw new DomainException(lang('file_claim_failed'));
                }

                return $id;
            });
        } catch (\Exception $e) {
            $this->languageDraftAbort($languagePlan);
            throw $e;
        }

        $this->languageDraftPurge($languagePlan, $id);
        audit()->writeAdminLog($adminId, AdminLogAction::CREATE, 1, (string) $data['name']);

        return $id;
    }

    /**
     * 更新提交（字段来自 ShowFormRequest::validated()）。
     *
     * @param array $data
     * @return void
     */
    public function update(array $data)
    {
        $id = Num::toIntOrZero(Arr::get($data, 'id', 0));
        if ($id <= 0) {
            throw new DomainException(lang('illegal'), route('admin.show'));
        }

        $show = Show::find($id);
        if (!$show) {
            throw new DomainException(lang('illegal'), route('admin.show'));
        }

        $adminId = (int) auth('admin')->id();
        // 内容形式归一：text / slots 互斥，slots 模式下 text 强制清空
        $slots = '';
        $text = (string) Arr::get($data, 'text', '');
        if (Arr::get($data, 'content_mode', 'text') === 'slots') {
            $slots = Slots::fromRows(Arr::get($data, 'slot_key', array()), Arr::get($data, 'slot_value', array()));
            $text = '';
        }
        $data['slots'] = $slots; // 供 languageDraftBegin 过滤译文 key

        $languagePlan = $this->languageDraftBegin('show', $data, $id, $adminId);
        $attributes = $show->getAttributes();
        $type = isset($attributes['type']) ? (string) $attributes['type'] : 'pc';
        $oldImageNumber = isset($attributes['image']) ? (string) $attributes['image'] : '';
        $new_image = '';
        if (isset($_FILES['image']['name']) && $_FILES['image']['name'] != '') {
            $new_image = attachment()->store('show', $id, UploadedFile::fromGlobals('image'), 'main', $this->uploadOptions($type)->withUploader('admin', $adminId));
        }
        $deleteImage = ($new_image === '' && !empty($data['image_delete']));

        $update_data = array(
            'name' => $data['name'],
            'link' => Arr::get($data, 'link', ''),
            'text' => $text,
            'slots' => $slots,
            'sort' => Num::toIntOrZero(Arr::get($data, 'sort', 0)),
        );

        if ($new_image !== '') {
            $update_data['image'] = $new_image;
        } elseif ($deleteImage) {
            $update_data['image'] = '';
        }

        try {
            DB::transaction(function () use ($show, $update_data, $id, $adminId, $languagePlan) {
                $show->fill($update_data, 'update')->save();
                $this->languageDraftCommit($languagePlan, $id, $adminId);
            });
        } catch (\Exception $e) {
            $this->languageDraftAbort($languagePlan);
            throw $e;
        }

        $this->languageDraftPurge($languagePlan, $id);
        if ($deleteImage && $oldImageNumber !== '') {
            attachment()->delete($oldImageNumber);
        }
        audit()->writeAdminLog($adminId, AdminLogAction::UPDATE, 1, (string) $data['name']);
    }

    /**
     * 幻灯上传选项：show disk 映射到 images/slide/，按终端类型保留历史子目录。
     *
     * @param string $type pc / mobile / miniprogram
     * @return AttachmentUploadOptions
     */
    private function uploadOptions($type)
    {
        $directory = '';
        if ($type === 'miniprogram') {
            $directory = MINIPROGRAM_DIR;
        } elseif ($type === 'mobile') {
            $directory = 'm';
        }

        return AttachmentUploadOptions::create()->withDirectory($directory);
    }

    /**
     * @param int $id
     * @return array|null
     */
    public function buildShowEditData($id)
    {
        $model = Show::find((int) $id);
        if (!$model) {
            return null;
        }
        $show = $model->getAttributes();
        $show['file_number'] = $show['image'];
        $show['image'] = attachment()->url($show['image']);

        // 分区文本编辑态：有 key 即 slots 模式，行列表供表单渲染
        $rawSlots = isset($show['slots']) ? $show['slots'] : '';
        $show['slot_rows'] = Slots::toRows($rawSlots);
        $show['content_mode'] = Slots::hasKeys($rawSlots) ? 'slots' : 'text';

        return $show;
    }

    /**
     * 单条删除：二次确认或执行删除
     *
     * @param int $id
     * @param array $data
     * @return array{message: string, back_url: string, timeout: string, confirm_url: string}
     * @throws DomainException 需确认时抛出，由入口 `$context->message->respond()`；已确认则删除并返回
     */
    public function delete($id, array $data)
    {
        $id = (int) $id;
        if ($id < 1) {
            throw new DomainException(lang('illegal'), route('admin.show'));
        }

        $model = Show::find($id, 'name, image');
        if (!$model) {
            throw new DomainException(lang('illegal'), route('admin.show'));
        }
        $show = $model->getAttributes();

        $showName = isset($show['name']) ? $show['name'] : '';
        $showName = $showName ? $showName : '';

        if (isset($data['confirm'])) {
            $showImg = isset($show['image']) ? $show['image'] : '';
            attachment()->delete($showImg);
            audit()->writeAdminLog((int) auth('admin')->id(), AdminLogAction::DELETE, 1, (string) $showName);
            Show::destroy($id);

            return array(
                'message' => lang('del_succes'),
                'back_url' => route('admin.show'),
            );
        }

        $delCheck = preg_replace('/d%/Ums', $showName, lang('del_check'));
        return array(
            'message' => $delCheck,
            'back_url' => route('admin.show'),
            'timeout' => '30',
            'confirm_url' => route('admin.show.destroy', array('id' => $id)),
        );
    }
}
