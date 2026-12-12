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

namespace Dou\Front\Model\Show;

use Dou\Core\Facade\DB;
use Dou\Core\Orm\Builder;
use Dou\Core\Orm\Model;
use Dou\Core\Support\Slots;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台幻灯数据模型（show 表）。
 *
 * showList() 为静态门面：直返成品数组（不返回 Builder）。
 */
class Show extends Model
{
    protected $table = 'show';
    protected $primary = 'id';

    /** @var array */
    protected $casts = array(
        'id' => 'int',
        'sort' => 'int',
        'image' => 'attachment',
    );

    /** @var array */
    protected $translatable = array('name', 'link', 'image', 'text');

    /** @var string */
    protected $translatableModule = 'show';

    /** @var array */
    protected $prefetchers = array(
        'attachment' => 'image',
        'language' => 'name,link,image,text',
    );

    /**
     * 按终端类型过滤（type 字段；空串不过滤）。
     *
     * @param Builder $query
     * @param string $type pc / miniprogram 等
     * @return Builder
     */
    public function scopeForType(Builder $query, $type = 'pc')
    {
        if ($type === '') {
            return $query;
        }

        return $query->where('type', $type);
    }

    /**
     * 默认排序：sort ASC, id ASC。
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeOrderBySort(Builder $query)
    {
        return $query->order('sort ASC, id ASC');
    }

    /**
     * 幻灯 / 横幅列表（成品数组）。
     *
     * @param string $type pc / miniprogram 等；空串返回全部
     * @return array
     */
    public static function showList($type = 'pc')
    {
        $query = DB::table('show');
        if ($type) {
            $query->where('type', $type);
        }
        $rows = $query->order('sort ASC, id ASC')->select();

        // 分区文本多语言覆盖：整页 ids 一次性预热，避免循环内逐行查询
        $slotsIds = array();
        foreach ((array) $rows as $slotsRow) {
            if (isset($slotsRow['id'])) {
                $slotsIds[] = (int) $slotsRow['id'];
            }
        }
        language()->warmup('show', $slotsIds, 'slots');

        $show_list = array();
        foreach ((array) $rows as $row) {
            $row = language()->langBox($row, 'show', 'name, image, link, text');

            $text = (string) $row['text'];
            $text_array = $text === ''
                ? array()
                : explode("\n", str_replace(array("\r\n", "\r"), "\n", $text));

            // 分区文本：主表 map 为基底，多语言覆盖仅替换默认已有键
            $rawSlots = isset($row['slots']) ? $row['slots'] : '';
            $slots = Slots::merge($rawSlots, language()->langValue($rawSlots, 'show', $row['id'], 'slots'));

            $show_list[] = array(
                'id' => $row['id'],
                'name' => $row['name'],
                'link' => $row['link'],
                'image' => attachment()->url($row['image']),
                'text' => $row['text'],
                'text_array' => $text_array,
                'slots' => $slots,
                'sort' => $row['sort'],
            );
        }

        return $show_list;
    }
}
