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

namespace Dou\Core\Service\Data;

use Dou\Core\Contract\DataServiceContract;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\BaseService;
use Dou\Core\Support\Slots;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * data 模块核心服务：碎片化数据读取，承载 {@see DataServiceContract} 的真实现。
 *
 * 主题字典与旧 box 列表共用一次主题读取，按模块筛选的查询独立加载所需的子集。
 */
class DataService extends BaseService implements DataServiceContract
{
    /**
     * 整张 dict 的实例缓存（首次调 get() 时填充）。
     *
     * @var array|null
     */
    private $getCache = null;

    /** @var array 各主题原始行及按父级主键分组的子行 */
    private $themes = array();

    /**
     * 按 (group, item, parent) tuple 缓存的模块查询结果。
     *
     * @var array<string, array>
     */
    private $queryCache = array();

    /**
     */
    public function __construct()
    {
    }

    /**
     * 读取当前模板下整张 data 数据，可按 code / field 精确取值。
     *
     * 模板（theme 列）按上下文解析：常规端取网站主题；api 端（小程序）在此基础上再叠加
     * 小程序模板包（site.miniprogram_code）的行，见 {@see fetchAll()}。
     * 首次调用时每个主题读取一次，之后任何形态的访问全部命中实例缓存。
     *
     * - get()                          整张 dict（按 code 索引）
     * - get('abc')                     单行 array|null
     * - get('abc', 'name')             单字段 mixed|null
     * - get('abc', 'image', '/d.png')  带默认值
     *
     * @param string|null $code
     * @param string|null $field
     * @param mixed       $default
     * @return mixed
     */
    public function get($code = null, $field = null, $default = null)
    {
        if ($this->getCache === null) {
            $this->getCache = $this->fetchAll();
        }

        if ($code === null) {
            return $this->getCache;
        }

        if (!isset($this->getCache[$code])) {
            return $default;
        }

        if ($field === null) {
            return $this->getCache[$code];
        }

        return isset($this->getCache[$code][$field]) ? $this->getCache[$code][$field] : $default;
    }

    /**
     * 组装当前网站主题的旧 box 列表，兼容数字和分组编码索引。
     *
     * @return array 旧模板使用的 box 列表
     */
    public function legacyBoxList()
    {
        $theme = $this->loadTheme((string) Config::get('site.site_theme', ''));
        $list = array();
        foreach ($theme['rows'] as $parent) {
            $slug = (string) $parent['code'];
            if ((int) $parent['is_class'] !== 1 || $slug === '') {
                continue;
            }

            $rows = isset($theme['children'][$parent['id']]) ? $theme['children'][$parent['id']] : array();
            $rows = array_filter($rows, function ($row) {
                return $row['parent_scope'];
            });
            $boxes = self::formatLegacyBoxes($parent, $rows);
            $list[] = $boxes;
            $list[$slug] = $boxes;
        }

        return $list;
    }

    /**
     * 组装指定分组的旧 box 条目，保留原始图片引用。
     *
     * @param array $parent 分组行
     * @param array $rows 同一分组的子行
     * @return array 旧版 box 条目
     */
    public static function formatLegacyBoxes(array $parent, array $rows)
    {
        $parent = language()->langBox($parent, 'data', 'name');
        $className = isset($parent['name']) ? $parent['name'] : '';
        $ids = array();
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['id'])) {
                $ids[] = (int) $row['id'];
            }
        }
        language()->warmup('data', $ids, 'name,text,link,slots');

        $list = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $row = language()->langBox($row, 'data', 'name, text, link');
            $text = isset($row['text']) ? (string) $row['text'] : '';
            $textArray = $text === ''
                ? array()
                : explode("\n", str_replace(array("\r\n", "\r"), "\n", $text));
            $rawSlots = isset($row['slots']) ? $row['slots'] : '';
            $slots = Slots::merge($rawSlots, language()->langValue($rawSlots, 'data', $row['id'], 'slots'));
            $imageRaw = isset($row['image']) ? $row['image'] : '';

            $list[] = array(
                'id' => isset($row['id']) ? (int) $row['id'] : 0,
                'class' => $className,
                'name' => isset($row['name']) ? $row['name'] : '',
                'text' => $text,
                'text_array' => $textArray,
                'slots' => $slots,
                'slots_count' => count($slots),
                'link' => isset($row['link']) ? $row['link'] : '',
                'file' => $imageRaw,
                'image' => $imageRaw !== '' ? attachment()->url($imageRaw) : '',
                'sort' => isset($row['sort']) ? (int) $row['sort'] : 50,
            );
        }

        return $list;
    }

    /**
     * 按 (group, item, parent) tuple 查询模块绑定数据。
     *
     * 同 tuple 在请求生命周期内只打一次 DB；典型用于 controller 取某条内容的 data 列表。
     *
     * @param string $group   data_group
     * @param string $item    data_item
     * @param string $parent  parent_code（递归层用）
     * @return array
     */
    public function query($group, $item = '', $parent = '')
    {
        $cacheKey = $group . '|' . $item . '|' . $parent;
        if (!isset($this->queryCache[$cacheKey])) {
            $this->queryCache[$cacheKey] = $this->fetchTree((string) $group, (string) $item, (string) $parent);
        }

        return $this->queryCache[$cacheKey];
    }

    /**
     * 载入整张 data 字典（`get()` 的缓存源）。
     *
     * 常规端（前台 / 后台）只载入当前网站主题的行；api 端（小程序）在网站主题行之上
     * 再叠加当前小程序模板包的行，同 code 由小程序模板行覆盖：既保证老模板能继续读到网站
     * 主题的公用片段，又能读到小程序模板自己的片段。
     *
     * 模板包标识取 {@see DataTemplate::currentCode()}：api 端按请求上报的包身份（X-MP-Code），
     * 未上报时回落后台启用值 site.miniprogram_code。
     *
     * @return array code => row
     */
    private function fetchAll()
    {
        $siteTheme = (string) Config::get('site.site_theme', '');
        $dataList = $this->buildThemeTree($siteTheme);

        if (!DataTemplate::inMiniprogram()) {
            return $dataList;
        }

        $miniprogramCode = DataTemplate::currentCode();
        if ($miniprogramCode === '' || $miniprogramCode === $siteTheme) {
            return $dataList;
        }

        return array_merge($dataList, $this->buildThemeTree($miniprogramCode));
    }

    /**
     * 一次载入主题行并按数据库的字符比较规则关联父级。
     *
     * @param string $theme 模板标识
     * @return array 排序后的原始行及各父级的子行
     */
    private function loadTheme($theme)
    {
        if (isset($this->themes[$theme])) {
            return $this->themes[$theme];
        }

        $table = DB::tableName('data');
        $sql = 'SELECT d.*, p.id AS parent_id, (p.data_group = d.data_group AND p.data_item = d.data_item) AS parent_scope'
            . ' FROM ' . $table . ' d LEFT JOIN ' . $table . ' p ON p.theme = d.theme AND p.code = d.parent_code'
            . ' WHERE d.theme = ? ORDER BY d.sort ASC, d.id ASC';
        $stmt = DB::stmtExecute($sql, array($theme), 's');
        $data = array('rows' => array(), 'children' => array());
        $ids = array();
        if ($stmt !== false) {
            $result = mysqli_stmt_get_result($stmt);
            if ($result) {
                while ($row = DB::fetchAssoc($result)) {
                    $data['rows'][] = $row;
                    $ids[] = (int) $row['id'];
                    if ($row['parent_id'] !== null) {
                        $data['children'][$row['parent_id']][] = $row;
                    }
                }
                mysqli_free_result($result);
            }
            mysqli_stmt_close($stmt);
        }

        language()->warmup('data', $ids, 'name,image,text,link,slots');
        $this->themes[$theme] = $data;

        return $data;
    }

    /**
     * 生成按编码索引的完整主题字典。
     *
     * @param string $theme 模板标识
     * @return array 含子树的主题字典
     */
    private function buildThemeTree($theme)
    {
        $data = $this->loadTheme($theme);
        $list = array();
        $nodes = array();
        foreach ($data['rows'] as $row) {
            $list[$row['code']] = $this->buildThemeNode($row, $data['children'], $nodes);
        }

        return $list;
    }

    /**
     * 整理主题行并复用已组装的节点。
     *
     * @param array $row 当前行
     * @param array $children 按父级主键分组的子行
     * @param array $nodes 已组装的节点
     * @return array 带子树的主题行
     */
    private function buildThemeNode(array $row, array $children, array &$nodes)
    {
        $id = $row['id'];
        if (!isset($nodes[$id])) {
            $nodes[$id] = $this->formatRow($row);
            if ($row['is_class'] && isset($children[$id])) {
                foreach ($children[$id] as $child) {
                    if ($child['parent_scope'] || $row['data_group'] === 'all') {
                        $nodes[$id]['child'][$child['code']] = $this->buildThemeNode($child, $children, $nodes);
                    }
                }
            }
        }

        return $nodes[$id];
    }

    /**
     * 按 group / item / parent 取 data 行并递归填充 is_class 父节点的 child。
     *
     * `$dataGroup == 'data'` 时不过滤 group / item / parent，对应整张模板数据；其余按字段精确过滤。
     * 主题（theme 列）按分组解析：小程序分组取 site.miniprogram_code，其余取 site.site_theme，
     * 见 {@see DataTemplate::codeForGroup()}；递归子行沿用同一模板。
     *
     * @param string      $dataGroup
     * @param string      $dataItem
     * @param string      $parentCode
     * @param string|null $theme 模板标识（null 时按分组解析）
     * @return array
     */
    private function fetchTree($dataGroup, $dataItem, $parentCode, $theme = null)
    {
        if ($theme === null) {
            $theme = DataTemplate::codeForGroup($dataGroup);
        }

        $query = DB::table('data')
            ->where('theme', (string) $theme);
        $dataList = array();

        if ($dataGroup != 'all' && $dataGroup != 'data') {
            $query->where('data_group', $dataGroup)
                ->where('data_item', $dataItem);
        }

        if ($dataGroup != 'data') {
            $query->where('parent_code', $parentCode);
        }

        $query->order('sort ASC, id ASC');
        $result = $query->select();

        // 分区文本多语言覆盖：整页 ids 一次性预热，避免循环内逐行查询
        $slotsIds = array();
        foreach ((array) $result as $slotsRow) {
            if (isset($slotsRow['id'])) {
                $slotsIds[] = (int) $slotsRow['id'];
            }
        }
        language()->warmup('data', $slotsIds, 'slots');

        foreach ((array) $result as $row) {
            $formatted = $this->formatRow($row);
            if ($row['is_class']) {
                $formatted['child'] = $this->fetchTree($row['data_group'], $row['data_item'], $row['code'], $theme);
            }
            $dataList[$row['code']] = $formatted;
        }

        return $dataList;
    }

    /**
     * 整理片段的语言、分区文本和附件地址。
     *
     * @param array $row 原始片段行
     * @return array 模板片段
     */
    private function formatRow(array $row)
    {
        $row = language()->langBox($row, 'data', 'name, image, text, link');
        $text = (string) $row['text'];
        $textArray = $text === ''
            ? array()
            : explode("\n", str_replace(array("\r\n", "\r"), "\n", $text));

        // 分区文本：主表 map 为基底，多语言覆盖仅替换默认已有键
        $rawSlots = isset($row['slots']) ? $row['slots'] : '';
        $slots = Slots::merge($rawSlots, language()->langValue($rawSlots, 'data', $row['id'], 'slots'));
        $image = attachment()->url($row['image']);

        return array(
            'id' => $row['id'],
            'data_group' => $row['data_group'],
            'data_item' => $row['data_item'],
            'name' => $row['name'],
            'code' => $row['code'],
            'image' => $image,
            'text' => $row['text'],
            'text_array' => $textArray,
            'slots' => $slots,
            'slots_count' => count($slots),
            'link' => $row['link'],
            'is_class' => $row['is_class'],
            'child' => array(),
            'content' => $row['image']
                ? '<img src="' . $image . '">'
                : '<span>' . $row['text'] . '</span>',
        );
    }
}
