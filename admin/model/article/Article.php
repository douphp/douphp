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

namespace Dou\Admin\Model\Article;

use Dou\Admin\Model\Concerns\PurgesRelatedOnDelete;
use Dou\Admin\Model\Concerns\SortableList;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Model\Concerns\ContentMutators;
use Dou\Core\Model\Concerns\HasCategoryFilter;
use Dou\Core\Orm\Builder;
use Dou\Core\Orm\Model;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台文章数据模型
 */
class Article extends Model
{
    use ContentMutators;
    use HasCategoryFilter;
    use PurgesRelatedOnDelete;
    use SortableList;

    /**
     * 对应的数据表名（主键沿用默认 id）。
     *
     * @var string
     */
    protected $table = 'article';

    /** @var array 列表读取时格式化（image→附件URL、created_at→Y-m-d、status→语言串三元组） */
    protected $casts = array(
        'category_id' => 'int',
        'sort' => 'int',
        'image' => 'attachment',
        'created_at' => 'datetime:Y-m-d',
        'status' => 'data_lang:status_',
    );

    /** @var array 列表批量预热附件 URL */
    protected $prefetchers = array(
        'attachment' => 'image',
    );

    /**
     * 允许批量写入的数据表字段白名单（持久化层）。
     *
     * 说明：
     * - 此处仅声明 article 表真实字段，供 Model::fill() 过滤入库数据使用。
     * - 不承担请求参数校验职责；表单校验规则请见 ArticleFormRequest::rules()。
     * - 允许只在请求层存在的控制参数（如 content_remote_image_local）不应放在此处。
     *
     * @var array
     */
    protected $fillable = array(
        'operator_type',
        'operator_id',
        'category_id',
        'title',
        'slug',
        'content',
        'keywords',
        'description',
        'metadata',
        'sort',
        'status',
        'created_at',
        'image',
    );

    /**
     * 关联分类（category_id → article_category）。
     *
     * @return \Dou\Core\Orm\Relations\BelongsTo
     */
    public function category()
    {
        return $this->belongsTo(ArticleCategory::class, 'category_id');
    }

    /**
     * 按标题关键字模糊筛选；空字符串透传。
     *
     * @param Builder $query
     * @param string $keyword
     * @return Builder
     */
    public function scopeFilterByKeyword(Builder $query, $keyword)
    {
        $keyword = (string) $keyword;
        if ($keyword === '') {
            return $query;
        }

        return $query->where('title', 'LIKE', '%' . $keyword . '%');
    }

    /**
     * 默认列表排序：启用手动排序时 sort ASC, id DESC，否则纯 id DESC。
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeApplyDefaultOrder(Builder $query)
    {
        $sort = Config::get('features.sort', false) ? 'sort ASC, id DESC' : 'id DESC';

        return $query->order($sort);
    }

    /**
     * 删除文章前：清理本条目全部附件（主图 / 正文图 / 附件）与多语言记录。
     *
     * 默认钩子只删 image 主图，正文图与附件会变成孤儿文件；这里按 module + item_id
     * 遍历 dou_file 全量删除（type 不限）。
     *
     * @return void
     */
    protected function purgeRelatedOnDelete()
    {
        foreach ((array) self::getFileNumberRows($this->getKey()) as $row) {
            attachment()->delete($row['number']);
        }
        $this->purgeMetadataOnDelete();
        $this->purgeLanguageOnDelete();
    }

    /**
     * 当前文章在 dou_file 中的全部附件行（仅取 number 字段）。
     *
     * @param string|int $articleId
     * @return array
     */
    public static function getFileNumberRows($articleId)
    {
        return DB::table('file')
            ->field('number')
            ->where('module', 'article')
            ->where('item_id', $articleId)
            ->order('id ASC')
            ->select();
    }
}
