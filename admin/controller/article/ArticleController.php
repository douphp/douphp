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

namespace Dou\Admin\Controller\Article;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Controller\Concerns\QuickEditable;
use Dou\Admin\Model\Article\Article;
use Dou\Admin\Model\Article\ArticleCategory;
use Dou\Admin\Request\Article\ArticleFormRequest;
use Dou\Admin\Service\Article\ArticleService;
use Dou\Admin\Service\Metadata\MetadataFormBuilder;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台文章控制器
 *
 * 格式校验由 ArticleFormRequest 完成（Action 注入按方法名绑定 scene），失败时抛出 DomainException；
 * 业务规则由 Service 内处理；统一由入口捕获 DomainException 并由 `$context->message->respond()` 输出。
 */
class ArticleController extends BaseController
{
    use QuickEditable;

    /** @var ArticleService */
    private $articleService;

    /** @var MetadataFormBuilder */
    private $metadataFormBuilder;

    /**
     * @param ArticleService $articleService
     * @param MetadataFormBuilder $metadataFormBuilder
     */
    public function __construct(ArticleService $articleService, MetadataFormBuilder $metadataFormBuilder)
    {
        $this->articleService = $articleService;
        $this->metadataFormBuilder = $metadataFormBuilder;
    }

    /**
     * 文章列表快速编辑字段声明。
     *
     * @return array
     */
    protected function quickEditConfig()
    {
        return array(
            'model' => Article::class,
            'fields' => array(
                'title' => array('type' => 'text', 'max' => 150),
                'sort' => array('type' => 'int'),
            ),
        );
    }

    /**
     * 文章列表
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $catId = $request->integer('category_id', 0);
        $keyword = trim((string) $request->input('keyword', ''));
        $page = $request->integer('page', 1);
        $sort = (string) $request->plainText('sort');
        $order = (string) $request->plainText('order');

        // 获取带分页的列表
        $result = $this->articleService->buildArticleListData($catId, $keyword, $page, $sort, $order);

        return $this->view('article.htm', [
            'ur_here' => lang('article_list'),
            'page_actions' => array(
                array('href' => route('admin.article.create'), 'text' => lang('article_create'), 'style' => 'add'),
            ),
            'rec' => 'default',
            'category_id' => $catId,
            'keyword' => $keyword,
            'article_category' => ArticleCategory::flat(),
            'article_list' => $result['list'],
            'pager' => $result['pager'],
            'metadata_schema' => $result['metadata_schema'],
        ]);
    }

    /**
     * 添加表单。
     *
     * 进入本 action 时顺手懒清当前 admin 在 article 模块下 7 天前未认领的草稿附件。
     *
     * @return Response
     */
    public function create()
    {
        $adminId = (int) auth('admin')->id();
        attachment()->cleanupUserDrafts('admin', $adminId, 'article');
        $draftToken = attachment()->newDraftToken('admin', $adminId);

        $article = $this->articleService->buildArticleDefaultData();

        $langFormState = $this->languageDraft()->buildFormState('article', '');
        return $this->view('article.htm', [
            'ur_here' => lang('article_create'),
            'page_actions' => array(
                array('href' => route('admin.article'), 'text' => lang('article_list'), 'style' => ''),
            ),
            'rec' => 'create',
            'article_category' => ArticleCategory::flat(),
            'item_id' => 0,
            'draft_token' => $draftToken,
            'item_content' => '',
            'article' => $article,
            'metadata_form' => $this->metadataFormBuilder->build('article', '', 0),
            'btn_lang' => $langFormState['btn_lang'],
            'lang_drafts' => $langFormState['lang_drafts'],
        ]);
    }

    /**
     * 提交新增
     *
     * 字段白名单与校验规则定义在 ArticleFormRequest::rules()。
     * Action 注入会按方法名自动绑定 scene=store。draft_token 由 store scene 强制必填。
     *
     * @param ArticleFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function store(ArticleFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();

        $draftToken = (string) $request->post('draft_token', '');
        $adminId = (int) auth('admin')->id();
        $newId = $this->articleService->insert($data, $draftToken, $adminId);

        return redirect(route('admin.article.edit', array('id' => $newId)))
            ->with('success', lang('article_add_succes'), route('admin.article'), lang('back_to_list'));
    }

    /**
     * 编辑表单
     *
     * @param Request $request
     * @return Response
     */
    public function edit(Request $request)
    {
        $id = $request->integer('id', 0);
        if ($id <= 0) {
            throw new DomainException(lang('illegal'), route('admin.article'));
        }

        $article = $this->articleService->buildArticleEditData($id);
        if ($article === null) {
            throw new DomainException(lang('illegal'), route('admin.article'));
        }

        $langFormState = $this->languageDraft()->buildFormState('article', $id);
        return $this->view('article.htm', [
            'ur_here' => lang('article_edit'),
            'page_actions' => array(
                array('href' => route('admin.article'), 'text' => lang('article_list'), 'style' => ''),
            ),
            'rec' => 'edit',
            'article_category' => ArticleCategory::flat(),
            'item_id' => $id,
            'draft_token' => '',
            'item_content' => $article['item_content'],
            'article' => $article,
            'metadata_form' => $this->metadataFormBuilder->build('article', isset($article['metadata']) ? $article['metadata'] : '', $id),
            'btn_lang' => $langFormState['btn_lang'],
            'lang_drafts' => $langFormState['lang_drafts'],
        ]);
    }

    /**
     * 提交更新（仅接受 POST；直接 GET 本地址会因无 token 触发非法操作并清空会话）
     *
     * 字段白名单与校验规则定义在 ArticleFormRequest::rules()。
     * Action 注入会按方法名自动绑定 scene=update。
     *
     * @param ArticleFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function update(ArticleFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();

        $this->articleService->update($data, (int) auth('admin')->id());
        return redirect(route('admin.article.edit', array('id' => (int) $data['id'])))
            ->with('success', lang('article_edit_succes'), route('admin.article'), lang('back_to_list'));
    }

    /**
     * 删除
     *
     * @param Request $request
     * @return Response
     */
    public function destroy(Request $request)
    {
        $id = $request->integer('id', 0);
        if ($id <= 0) {
            throw new DomainException(lang('illegal'), route('admin.article'));
        }

        $result = $this->articleService->delete($id, $request->post());
        return $this->respondDeleteResult($result);
    }

    /**
     * 批量操作
     *
     * @param Request $request
     * @return Response
     */
    public function action(Request $request)
    {
        $result = $this->articleService->action($request->post());

        return redirect($result['back_url'])->with('success', $result['message']);
    }
}
