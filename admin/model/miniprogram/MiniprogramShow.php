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

namespace Dou\Admin\Model\Miniprogram;

use Dou\Admin\Model\Concerns\PurgesRelatedOnDelete;
use Dou\Core\Orm\Model;

use Dou\Core\Facade\DB;
if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台小程序幻灯（show 表 type=miniprogram）
 */
class MiniprogramShow extends Model
{
    use PurgesRelatedOnDelete;

    /**
     * @var string
     */
    protected $table = 'show';

    /**
     * @var array
     */
    protected $fillable = array(
        'name',
        'link',
        'image',
        'type',
        'sort',
    );

    /**
     * @param int    $id
     * @param string $fields
     * @return \Dou\Core\Orm\Model|null
     */
    public static function findMiniprogramShow($id, $fields = '*')
    {
        $model = static::find($id, $fields);
        if (!$model) {
            return null;
        }
        if (!isset($model['type']) || $model['type'] !== 'miniprogram') {
            return null;
        }

        return $model;
    }

    /**
     * @param int $id
     * @return bool
     */
    public static function existsMiniprogramShow($id)
    {
        return (bool) DB::table(static::tableName())
            ->where('id', (int) $id)
            ->where('type', 'miniprogram')
            ->value('id');
    }
}
