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

use Dou\Core\Orm\Model;

use Dou\Core\Facade\DB;
if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台小程序参数（parameter 表 group=miniprogram）
 */
class MiniprogramParameter extends Model
{
    /**
     * @var string
     */
    protected $table = 'parameter';

    /**
     * @var array
     */
    protected $fillable = array(
        'value',
    );

    /**
     * 小程序参数行列表（与后台原排序一致）
     *
     * @return array
     */
    public static function listMiniprogramGroup()
    {
        return static::where('group', 'miniprogram')
            ->order('group DESC, sort ASC, id ASC')
            ->get();
    }

    /**
     * 仅更新白名单 name 对应的 value（且须为 miniprogram 分组）
     *
     * @param array $valuesByName name => value
     * @param array $allowedNames
     * @return void
     */
    public static function updateMiniprogramValues(array $valuesByName, array $allowedNames)
    {
        $allowed = array_flip($allowedNames);
        foreach ($valuesByName as $name => $value) {
            if (!isset($allowed[$name])) {
                continue;
            }
            static::where('name', $name)
                ->where('group', 'miniprogram')
                ->update(array('value' => $value));
        }
    }
}
