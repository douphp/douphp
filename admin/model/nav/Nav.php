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

namespace Dou\Admin\Model\Nav;

use Dou\Admin\Model\Concerns\PurgesRelatedOnDelete;
use Dou\Core\Facade\DB;
use Dou\Core\Orm\Model;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台主导航（nav 表）
 *
 * $fillable 与 NavFormRequest 分工同 ArticleModel。
 */
class Nav extends Model
{
    use PurgesRelatedOnDelete;

    /**
     * @var string
     */
    protected $table = 'nav';

    /** @var array */
    protected $casts = array(
        'id' => 'int',
        'parent_id' => 'int',
        'sort' => 'int',
        'status' => 'data_lang:nav_status_',
    );

    /**
     * 允许批量写入的字段（持久化层）。
     *
     * @var array
     */
    protected $fillable = array(
        'module',
        'name',
        'icon',
        'guide',
        'parent_id',
        'type',
        'sort',
        'status',
    );

    /**
     * 全表按 sort 排序（AR Collection，用于后台树形展示）。
     *
     * @return \Dou\Core\Orm\Collection
     */
    public static function listAllOrdered()
    {
        return static::order('sort ASC')->get();
    }

    /**
     * 全表按 sort 排序（原始数组形态）。
     *
     * @return array
     */
    public static function fetchAllOrdered()
    {
        return static::order('sort ASC')->get();
    }

    /**
     * 是否存在以指定 id 为父级的子导航。
     *
     * @param int $parentId
     * @return bool
     */
    public static function hasChild($parentId)
    {
        $childId = DB::table(static::tableName())->where('parent_id', (int) $parentId)->value('id');

        return (bool) $childId;
    }

    /**
     * 读取某条导航的 parent_id。
     *
     * @param int $id
     * @return mixed
     */
    public static function getParentId($id)
    {
        return DB::table(static::tableName())->where('id', (int) $id)->value('parent_id');
    }
}
