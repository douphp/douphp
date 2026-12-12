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

use Dou\Admin\Model\Article\Article;
use Dou\Admin\Model\Article\ArticleCategory;
use Dou\Admin\Service\Concerns\DecoratesAdminMetadata;
use Dou\Admin\Service\Concerns\SavesLanguageDrafts;
use Dou\Admin\Service\Concerns\SavesMetadata;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Service\Admin\AdminLogAction;
use Dou\Core\Service\Attachment\AttachmentUploadOptions;
use Dou\Core\Service\BaseService;
use Dou\Core\Service\Content\MarkdownRenderer;
use Dou\Core\Support\Arr;
use Dou\Core\Support\Check;
use Dou\Core\Support\Util;
use Dou\Core\Web\Http\UploadedFile;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台文章业务服务。
 *
 * 职责：
 * - 组织文章列表/表单展示数据（供 Controller assign）。
 * - 承载新增、更新、删除、批量操作等业务流程。
 * - 协调 Model、文件处理与后台日志，不直接承担请求校验。
 *
 */
class ArticleService extends BaseService
{
    use SavesMetadata;
    use SavesLanguageDrafts;
    use DecoratesAdminMetadata;
    /** @var MarkdownRenderer */
    private $markdown;

    /**
     * @param MarkdownRenderer $markdown
     */
    public function __construct(MarkdownRenderer $markdown)
    {
        $this->markdown = $markdown;
    }

    /**
     * 列表页数据：查询分页并补齐模板展示字段。
     *
     * @param string $catId
     * @param string $keyword
     * @param int $page
     * @return array list、pager
     */
    public function buildArticleListData($catId, $keyword, $page, $sort = '', $order = '')
    {
        $pageUrl = route('admin.article');
        $catId = (int) $catId;
        if ($catId > 0) {
            $pageUrl .= '&category_id=' . $catId;
        }
        if ($keyword !== '') {
            $pageUrl .= '&keyword=' . $keyword;
        }
        if ($sort !== '') {
            $pageUrl .= '&sort=' . rawurlencode($sort);
        }
        if ($order !== '') {
            $pageUrl .= '&order=' . rawurlencode($order);
        }

        $result = Article::with('category')
            ->filterByCategory($catId)
            ->filterByKeyword($keyword)
            ->field('id, title, category_id, image, sort, status, created_at, metadata')
            ->applyListOrder($sort, $order, array('id', 'title', 'sort', 'status', 'created_at'))
            ->paginate(15, $page, Util::normalizeQueryString($pageUrl));

        $articleList = array();
        foreach ($result['list'] as $model) {
            $row = $model->toArray();
            $articleList[] = array(
                'id' => $row['id'],
                'category_id' => $row['category_id'],
                'category' => isset($row['category']) ? $row['category'] : array(),
                'title' => $row['title'],
                'image' => $row['image'],
                'sort' => $row['sort'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'metadata' => isset($row['metadata']) ? $row['metadata'] : '',
            );
        }

        $metadataSchema = $this->decorateAdminMetadataRows('article', $articleList);

        return array(
            'list' => $articleList,
            'pager' => $result['pager'],
            'metadata_schema' => $metadataSchema,
        );
    }

    /**
     * 新增页默认数据：初始化 created_at。
     *
     * @return array
     */
    public function buildArticleDefaultData()
    {
        $article = array(
            'id' => '',
            'title' => '',
            'category_id' => '',
            'slug' => '',
            'keywords' => '',
            'description' => '',
            'image' => '',
            'attach_list_html' => '',
            'sort' => '50',
            'created_at' => date('Y-m-d H:i', time()),
        );

        return $article;
    }

    /**
     * 新增提交：处理正文/图片后入库并记录后台日志。
     *
     * 字段白名单与校验规则定义在 ArticleFormRequest::rules()。
     * Action 注入会按方法名自动绑定 scene=store。
     * @see \Dou\Admin\Request\Article\ArticleFormRequest::rules()
     *
     * @param array $data
     * @param string $draftToken
     * @param int $adminId
     * @return int 新增记录主键
     */
    public function insert(array $data, $draftToken, $adminId)
    {
        $draftToken = (string) $draftToken;
        $adminId = (int) $adminId;
        if ($draftToken === '' || $adminId <= 0) {
            throw new DomainException(lang('illegal'), route('admin.article'));
        }

        $content = isset($data['content']) ? $this->markdown->toStore($data['content']) : '';
        if (!empty($data['content_remote_image_local'])) {
            $content = attachment()->storeDraftContentImages('article', $content, 'admin', $adminId, $draftToken, 'content', '');
        }
        $data['content'] = $content;
        $data['operator_type'] = 'admin';
        $data['operator_id'] = $adminId;

        $image = attachment()->reserve('article', UploadedFile::fromGlobals('image'), 'admin', $adminId, 'main', AttachmentUploadOptions::create());
        $data['image'] = $image;
        $metadataPlan = $this->metadataBegin('article', $data, 0, '', $adminId);
        $languagePlan = $this->languageDraftBegin('article', $data, 0, $adminId);
        if ($metadataPlan !== null) {
            $data['metadata'] = $metadataPlan['json'];
        }

        try {
            $newId = (int) DB::transaction(function () use ($data, $image, $draftToken, $adminId, $metadataPlan, $languagePlan) {
                $article = Article::create($data);
                if (!$article) {
                    throw new DomainException(lang('operation_failed'), route('admin.article'));
                }
                $newId = (int) $article->getKey();
                if ($newId <= 0) {
                    throw new DomainException(lang('operation_failed'));
                }

                attachment()->claimByToken('article', $draftToken, $newId, 'admin', $adminId);
                $this->languageDraftCommit($languagePlan, $newId, $adminId);
                $this->metadataCommit($metadataPlan, $newId, $adminId);
                if ($image !== '' && attachment()->adopt('article', $image, $newId, 'admin', $adminId) < 1) {
                    throw new DomainException(lang('file_claim_failed'));
                }

                return $newId;
            });
        } catch (\Exception $e) {
            $this->languageDraftAbort($languagePlan);
            throw $e;
        }

        $this->metadataPurge($metadataPlan, $newId);
        $this->languageDraftPurge($languagePlan, $newId);
        audit()->writeAdminLog($adminId, AdminLogAction::CREATE, 1, (string) $data['title']);

        return $newId;
    }

    /**
     * 编辑页数据：读取记录并转换为模板展示格式。
     *
     * @param int $id
     * @return array|null
     */
    public function buildArticleEditData($id = '')
    {
        $model = Article::find($id);
        if (!$model) {
            return null;
        }

        // 编辑表单需要原始列值，再按表单语义逐项格式化（不走列表 cast）
        $article = $model->getAttributes();
        $article['file_number'] = $article['image'];
        $article['image'] = attachment()->url($article['image']);
        $article['attach_list_html'] = attachment()->attachList('article', (int) $id, 'attach');
        $article['created_at'] = date('Y-m-d H:i', Util::toTimestamp($article['created_at']) ?: time());
        $article['item_content'] = $this->markdown->toHtml($article['content']);

        return $article;
    }

    /**
     * 更新提交：校验目标记录存在后处理正文/图片并写回。
     *
     * 字段白名单与校验规则定义在 ArticleFormRequest::rules()。
     * Action 注入会按方法名自动绑定 scene=update。
     * @see \Dou\Admin\Request\Article\ArticleFormRequest::rules()
     *
     * @param array $data
     * @param int $adminId
     * @return void
     */
    public function update(array $data, $adminId)
    {
        $adminId = (int) $adminId;
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        if ($id <= 0 || $adminId <= 0) {
            throw new DomainException(lang('illegal'), route('admin.article'));
        }

        $article = Article::find($id);
        if (!$article) {
            throw new DomainException(lang('article_not_exist'), route('admin.article'));
        }
        $articleAttributes = $article->getAttributes();
        $oldImageNumber = isset($articleAttributes['image']) ? (string) $articleAttributes['image'] : '';

        $metadataPlan = $this->metadataBegin('article', $data, $id, $this->metadataExistingRaw($article), $adminId);
        $languagePlan = $this->languageDraftBegin('article', $data, $id, $adminId);
        $image = attachment()->store('article', $id, UploadedFile::fromGlobals('image'), 'main', AttachmentUploadOptions::create()->withUploader('admin', $adminId));
        $deleteImage = ($image === '' && !empty($data['image_delete']));
        $content = '';
        if (isset($data['content'])) {
            $content = $this->markdown->toStore($data['content']);
            if (!empty($data['content_remote_image_local'])) {
                $content = attachment()->storeContentImages('article', $id, $content, 'content', '', AttachmentUploadOptions::create()->withUploader('admin', $adminId));
            }
        }
        $data['content'] = $content;

        if ($image) {
            $data['image'] = $image;
        } elseif ($deleteImage) {
            $data['image'] = '';
        }
        if ($metadataPlan !== null) {
            $data['metadata'] = $metadataPlan['json'];
        }

        try {
            DB::transaction(function () use ($article, $data, $metadataPlan, $id, $adminId, $languagePlan) {
                if ($article->fill($data, 'update')->save() === false) {
                    throw new DomainException(lang('operation_failed'), route('admin.article'));
                }
                $this->languageDraftCommit($languagePlan, $id, $adminId);
                $this->metadataCommit($metadataPlan, $id, $adminId);
            });
        } catch (\Exception $e) {
            $this->metadataAbort($metadataPlan);
            $this->languageDraftAbort($languagePlan);
            throw $e;
        }

        $this->metadataPurge($metadataPlan, $id);
        $this->languageDraftPurge($languagePlan, $id);
        if ($deleteImage && $oldImageNumber !== '') {
            attachment()->delete($oldImageNumber);
        }

        audit()->writeAdminLog($adminId, AdminLogAction::UPDATE, 1, (string) $data['title']);
    }

    /**
     * 单条删除：按 confirm 分支执行二次确认或实际删除。
     *
     * @param string $id
     * @param array $data
     * @return array{message: string, back_url: string, timeout: string, confirm_url: string}
     * @throws DomainException 记录不存在时抛出
     */
    public function delete($id, array $data)
    {
        $model = Article::find($id, 'title, image');
        if (!$model) {
            throw new DomainException(lang('article_not_exist'), route('admin.article'));
        }
        $article = $model->getAttributes();

        if (isset($data['confirm'])) {
            if (!Article::destroy((int) $id)) {
                throw new DomainException(lang('operation_failed'), route('admin.article'));
            }
            audit()->writeAdminLog((int) auth('admin')->id(), AdminLogAction::DELETE, 1, (string) $article['title']);
            return array(
                'message' => lang('article_del_succes'),
                'back_url' => route('admin.article'),
            );
        }

        $delCheck = str_replace('d%', $article['title'], lang('del_check'));
        return array(
            'message' => $delCheck,
            'back_url' => route('admin.article'),
            'timeout' => '30',
            'confirm_url' => route('admin.article.destroy', array('id' => (int) $id)),
        );
    }

    /**
     * 批量操作：支持批量删除与批量转移分类。
     *
     * @param array $data
     * @return array{message: string, back_url: string}
     * @throws DomainException 参数不合法或动作类型不支持时抛出
     */
    public function action(array $data)
    {
        $action = Arr::get($data, 'action', '');

        if (empty($data['checkbox']) || !is_array($data['checkbox'])) {
            throw new DomainException(lang('article_select_empty'), route('admin.article'));
        }

        $ids = Check::intIds($data['checkbox']);
        if (empty($ids)) {
            throw new DomainException(lang('article_select_empty'), route('admin.article'));
        }

        if ($action === 'del_all') {
            $deleted = Article::destroy($ids);
            if ($deleted === 0) {
                throw new DomainException(lang('operation_failed'), route('admin.article'));
            }
            audit()->writeAdminLog((int) auth('admin')->id(), AdminLogAction::DELETE, 1, 'bulk:ARTICLE (' . $deleted . ' items)', 'article');
            $message = $deleted < count($ids) ? sprintf(lang('del_batch_partial'), $deleted, count($ids) - $deleted) : lang('del_succes');
            return array('message' => $message, 'back_url' => route('admin.article'));
        }

        if ($action === 'category_move') {
            $target = Arr::get($data, 'new_cat_id', '');
            if ((!is_int($target) && !is_string($target)) || !Check::number((string) $target)) {
                throw new DomainException(lang('category_select_empty'), route('admin.article'));
            }
            $categoryId = (int) $target;
            if ($categoryId !== 0 && !ArticleCategory::whereKey($categoryId)->exists()) {
                throw new DomainException(lang('category_not_exist'), route('admin.article'));
            }
            if (Article::whereIn('id', $ids)->update(array('category_id' => $categoryId)) === false) {
                throw new DomainException(lang('operation_failed'), route('admin.article'));
            }
            audit()->writeAdminLog((int) auth('admin')->id(), AdminLogAction::UPDATE, 1, 'category_move:ARTICLE (' . count($ids) . ' items)', 'article');
            return array('message' => lang('category_move_batch_succes'), 'back_url' => route('admin.article'));
        }

        throw new DomainException(lang('select_empty'), route('admin.article'));
    }
}
