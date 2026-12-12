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

namespace Dou\Admin\Model\Page;

use Dou\Admin\Model\Concerns\PurgesRelatedOnDelete;
use Dou\Core\Facade\DB;
use Dou\Core\Model\Concerns\HasPageTree;
use Dou\Core\Orm\Model;
use Dou\Core\Service\Content\MarkdownRenderer;
use Dou\Core\Support\Str;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台单页表（page）数据模型
 */
class Page extends Model
{
    use HasPageTree;
    use PurgesRelatedOnDelete;

    /**
     * @var string
     */
    protected $table = 'page';

    /**
     * 允许批量写入的字段（持久化层，与 PageFormRequest 请求层分工）。
     *
     * @var array
     */
    protected $fillable = array(
        'slug',
        'parent_id',
        'name',
        'content',
        'keywords',
        'description',
        'metadata',
        'editor_code',
        'mode',
    );

    /**
     * 按主键取 name（页面名称）。
     *
     * @param int $id
     * @return string
     */
    public static function getPageNameById($id)
    {
        $name = DB::table(static::tableName())->where('id', (int) $id)->value('name');
        return $name ? $name : '';
    }

    /**
     * 取某父级下第一条子页主键（有子页时非空）。
     *
     * @param int $parentId
     * @return mixed
     */
    public static function getFirstChildIdByParentId($parentId)
    {
        return DB::table(static::tableName())->where('parent_id', (int) $parentId)->value('id');
    }

    /**
     * 取 editor_code。
     *
     * @param int $id
     * @return string
     */
    public static function getEditorCodeById($id)
    {
        $code = DB::table(static::tableName())->where('id', (int) $id)->value('editor_code');
        return $code ? $code : '';
    }

    /**
     * editor_code 是否已被占用。
     *
     * @param string $code
     * @return bool
     */
    public static function editorCodeExists($code)
    {
        return (bool) static::where('editor_code', $code)->exists();
    }

    /**
     * 首页 / 公共区域 about 装配位数据：含 name、content、link（页面 URL）、page_list（子页树）。
     *
     * 优先取 slug='about'，缺省回退 id=1；多语言覆写 name / content / description，
     * description 非空时用 description 作为 content，否则用 Markdown 渲染后 Str::excerpt 300 字摘要。
     *
     * @return array
     */
    public static function about()
    {
        $aboutModel = static::where('slug', 'about')->first();
        if (!$aboutModel) {
            $aboutModel = static::find(1);
        }
        $about = $aboutModel ? $aboutModel->getAttributes() : null;
        if (!is_array($about)) {
            return array(
                'name' => '',
                'content' => '',
                'description' => '',
                'link' => route('page.show', ['id' => 1]),
                'page_list' => array(),
            );
        }

        $about = language()->langBox($about, 'page', 'name, content, description');

        $rendered = app(MarkdownRenderer::class)->toHtml($about['content']);
        $about['content'] = $about['description'] ? $about['description'] : Str::excerpt($rendered, 300, false);
        $about['link'] = route('page.show', ['id' => $about['id']]);
        $about['page_list'] = static::pageTree($about['id']);

        return $about;
    }
}
