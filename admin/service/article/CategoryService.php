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

namespace Dou\Admin\Service\Article;

use Dou\Admin\Model\Article\ArticleCategory;
use Dou\Admin\Service\Concerns\SavesLanguageDrafts;
use Dou\Admin\Service\Nav\NavCategorySyncService;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Service\Admin\AdminLogAction;
use Dou\Core\Service\Attachment\AttachmentUploadOptions;
use Dou\Core\Service\BaseService;
use Dou\Core\Support\Arr;
use Dou\Core\Support\Check;
use Dou\Core\Web\Http\UploadedFile;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台文章分类业务服务（与 CategoryController 对应）
 *
 * 格式校验（required / alpha_dash / unique）已上移至 CategoryFormRequest；
 * 此处只做纯业务规则判断，
 * 失败时抛出 DomainException，由全局处理器统一输出提示。
 */
class CategoryService extends BaseService
{
    use SavesLanguageDrafts;

    /** @var NavCategorySyncService */
    private $navCategorySync;

    /**
     * @param NavCategorySyncService $navCategorySync
     */
    public function __construct(NavCategorySyncService $navCategorySync)
    {
        $this->navCategorySync = $navCategorySync;
    }

    /**
     * 新增表单默认数据
     *
     * @return array
     */
    public function buildCategoryDefaultData()
    {
        return array(
            'id' => '',
            'name' => '',
            'slug' => '',
            'icon' => '',
            'parent_id' => 0,
            'keywords' => '',
            'description' => '',
            'sync_to_nav' => '0',
            'sort' => 50,
        );
    }

    /**
     * 编辑表单：按主键取分类
     *
     * @param int $catId
     * @return array|null
     */
    public function buildCategoryEditData($catId)
    {
        $catInfoModel = ArticleCategory::find((int) $catId);
        if (!$catInfoModel) {
            return null;
        }

        $catInfo = $catInfoModel->getAttributes();
        $catInfo['file_number'] = Check::fileNumber($catInfo['icon']) ? $catInfo['icon'] : '';
        $catInfo['icon'] = Check::fileNumber($catInfo['icon']) ? attachment()->url($catInfo['icon']) : $catInfo['icon'];

        return $catInfo;
    }

    /**
     * 新增提交（格式校验已由 CategoryFormRequest 完成）。
     *
     * @see \Dou\Admin\Request\Article\CategoryFormRequest::rules()
     *
     * @param array $data
     * @param int $adminId
     * @return int 新增分类主键
     */
    public function insert(array $data, $adminId)
    {
        $adminId = (int) $adminId;
        if ($adminId <= 0) {
            throw new DomainException(lang('illegal'), route('admin.article.category'));
        }

        $iconMode = Config::get('site.open_icon', '');
        $textIcon = $iconMode === 'text' ? Arr::get($data, 'icon', '') : '';
        $iconFile = $iconMode === 'image' ? UploadedFile::fromGlobals('icon') : null;
        $icon = attachment()->reserve('article_category', $iconFile, 'admin', $adminId, 'main', AttachmentUploadOptions::create());
        $data['icon'] = $iconMode === 'image' ? $icon : $textIcon;

        $languagePlan = $this->languageDraftBegin('article_category', $data, 0, $adminId);
        $newCatId = (int) DB::transaction(function () use ($data, $icon, $adminId, $languagePlan) {
            $category = ArticleCategory::create($data);
            if (!$category) {
                throw new DomainException(lang('illegal'), route('admin.article.category'));
            }
            $newCatId = (int) $category->getKey();
            if ($newCatId <= 0) {
                throw new DomainException(lang('operation_failed'));
            }

            $this->languageDraftCommit($languagePlan, $newCatId, $adminId);
            if ($icon !== '' && attachment()->adopt('article_category', $icon, $newCatId, 'admin', $adminId) < 1) {
                throw new DomainException(lang('file_claim_failed'));
            }

            return $newCatId;
        });

        $this->languageDraftPurge($languagePlan, $newCatId);

        if (isset($data['sync_to_nav']) && (int) $data['sync_to_nav'] === 1) {
            $this->navCategorySync->syncForCategory('article_category', $newCatId);
        }

        audit()->writeAdminLog($adminId, AdminLogAction::CREATE, 1, (string) $data['name']);

        return $newCatId;
    }

    /**
     * 更新提交（格式校验已由 CategoryFormRequest 完成）。
     *
     * @see \Dou\Admin\Request\Article\CategoryFormRequest::rules()
     *
     * @param array $data
     * @param int $adminId
     * @return void
     */
    public function update(array $data, $adminId)
    {
        $adminId = (int) $adminId;
        $catId = isset($data['category_id']) ? (int) $data['category_id'] : 0;
        if ($catId <= 0 || $adminId <= 0) {
            throw new DomainException(lang('illegal'), route('admin.article.category'));
        }

        $category = ArticleCategory::find($catId);
        if (!$category) {
            throw new DomainException(lang('item_not_exist'), route('admin.article.category'));
        }

        $iconMode = Config::get('site.open_icon', '');
        $previousParentId = (int) $category->getRawAttribute('parent_id');
        $icon = (string) $category->getRawAttribute('icon');
        $oldIconNumber = $icon;
        if ($iconMode === 'image') {
            $boxed = attachment()->store(
                'article_category',
                $catId,
                UploadedFile::fromGlobals('icon'),
                'main',
                AttachmentUploadOptions::create()
                    ->withPrimaryKey('id')
                    ->withBusinessField('icon')
                    ->withUploader('admin', $adminId)
            );
            $deleteIcon = ($boxed === '' && !empty($data['icon_delete']));
            if ($boxed !== '') {
                $icon = $boxed;
            } elseif ($deleteIcon) {
                $icon = '';
            }
        } elseif ($iconMode === 'text') {
            $icon = Arr::get($data, 'icon', '');
        }
        $data['icon'] = $icon;

        $languagePlan = $this->languageDraftBegin('article_category', $data, $catId, $adminId);
        try {
            DB::transaction(function () use ($category, $data, $catId, $adminId, $languagePlan) {
                if ($category->fill($data, 'update')->save() === false) {
                    throw new DomainException(lang('operation_failed'), route('admin.article.category'));
                }
                $this->languageDraftCommit($languagePlan, $catId, $adminId);
            });
        } catch (\Exception $e) {
            $this->languageDraftAbort($languagePlan);
            throw $e;
        }
        $this->languageDraftPurge($languagePlan, $catId);
        if (!empty($deleteIcon) && $oldIconNumber !== '') {
            attachment()->delete($oldIconNumber);
        }

        if (isset($data['sync_to_nav']) && (int) $data['sync_to_nav'] === 1) {
            $this->navCategorySync->syncForCategory('article_category', $catId, $previousParentId);
        }

        audit()->writeAdminLog($adminId, AdminLogAction::UPDATE, 1, (string) $data['name']);
    }

    /**
     * 删除：占用/子类拦截 → 二次确认 → 执行
     *
     * @param int $catId
     * @param array $data
     * @return array{message: string, back_url: string, timeout: string, confirm_url: string}
     * @throws DomainException 业务阻断时抛出
     */
    public function delete($catId, array $data)
    {
        $cateInfoModel = ArticleCategory::find((int) $catId);
        if (!$cateInfoModel) {
            throw new DomainException(lang('item_not_exist'), route('admin.article.category'));
        }
        $cateInfo = $cateInfoModel->getAttributes();
        $catNameStr = $cateInfo['name'];

        if (ArticleCategory::hasRecords($catId) || ArticleCategory::hasChildCategory($catId)) {
            $message = str_replace('d%', $catNameStr, lang('article_category_del_is_parent'));
            throw new DomainException($message, route('admin.article.category'), '3');
        }

        if (!isset($data['confirm'])) {
            $delCheck = str_replace('d%', $catNameStr, lang('del_check'));
            return array(
                'message' => $delCheck,
                'back_url' => route('admin.article.category'),
                'timeout' => '30',
                'confirm_url' => route('admin.article.category.destroy', array('id' => (int) $catId)),
            );
        }

        $icon = isset($cateInfo['icon']) ? $cateInfo['icon'] : '';
        if (!ArticleCategory::destroy((int) $catId)) {
            throw new DomainException(lang('operation_failed'), route('admin.article.category'));
        }
        if (Check::fileNumber($icon)) {
            attachment()->delete($icon);
        }

        $this->navCategorySync->deleteForCategory('article_category', $catId);
        audit()->writeAdminLog((int) auth('admin')->id(), AdminLogAction::DELETE, 1, (string) $catNameStr);

        return array(
            'message' => lang('article_category_del_succes'),
            'back_url' => route('admin.article.category'),
        );
    }
}
