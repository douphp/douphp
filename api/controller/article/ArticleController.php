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

namespace Dou\Api\Controller\Article;

use Dou\Api\Controller\BaseController;
use Dou\Core\Facade\RouteId;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Foundation\Extension\Module;
use Dou\Core\Support\Util;
use Dou\Core\Web\Http\ApiResponse;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;
use Dou\Front\Model\Article\Article;
use Dou\Front\Model\Article\ArticleCategory;
use Dou\Front\Service\Article\ArticleService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台文章控制器
 */
class ArticleController extends BaseController
{
    /** @var ArticleService */
    private $articleService;

    /**
     * @param ArticleService $articleService
     */
    public function __construct(ArticleService $articleService)
    {
        $this->articleService = $articleService;
    }

    /**
     * 文章列表 / 分类 / 归档
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $catId = RouteId::category('article_category', $this->categoryListRequestId($request), $request->input('category_slug'));
        if ($catId == -1) {
            throw new DomainException(lang('page_wrong'));
        }

        // 日期归档
        $archive = Util::parseArchive($request->input('year'), $request->input('month'));
        if ($archive) {
            $catId = 0;
        }

        $pageSize = Config::get('pagination.article', 10);
        $data = $this->articleService->buildArticleListData(
            $catId,
            $request->integer('page', 1),
            $pageSize,
            $archive
        );

        $articleList = $data['article_list'];
        $cateInfo = Article::categoryInfo($catId);

        $title = Article::categoryLabel($cateInfo, Article::tableName());

        $data = array(
            'title' => $title,
            'category_id' => $catId,
            'article_list' => $articleList,
            'article_category' => ArticleCategory::tree($catId),
            'cate_info' => $cateInfo,
        );

        return ApiResponse::success($data);
    }

    /**
     * 文章详情
     *
     * @param Request $request
     * @return Response
     */
    public function show(Request $request)
    {
        $id = RouteId::column('article', $request->input('id'), $request->input('category_slug'), $request->input('slug'));
        if ($id == -1) {
            throw new DomainException(lang('page_wrong'));
        }

        $article = $this->articleService->buildArticleShowData($id);
        if ($article === null) {
            throw new DomainException(lang('page_wrong'));
        }

        // 访问统计
        $this->articleService->recordArticleView($id);
        $article['click'] = (int) $article['click'] + 1;

        // 数据封装
        $data['title'] = lang('article_detail');
        $comment = Module::make('comment');
        $data['comment'] = $comment ? $comment->data('article', $id, 10, $request->integer('page', 1)) : array();
        $data['article'] = $article;

        return ApiResponse::success($data);
    }
}
