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

namespace Dou\Admin\Model\Setting;

use Dou\Core\Facade\DB;
use Dou\Core\Orm\Model;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台设置数据模型（config / parameter）。
 *
 * 持久化字段集合由运行时数据库中的 config.name、parameter.name 决定，
 * 与 {@see SettingFormRequest} 动态 rules 共用同一查询来源。
 *
 * @property string $table 名义主表（通用 CRUD 少用，主要为命名空间归属）
 */
class Setting extends Model
{
    /**
     * @var string
     */
    protected $table = 'config';

    /**
     * 供表单校验：config 表全部 name => 规则后缀（array 类型用 array 规则，其余为空串表示仅白名单）。
     *
     * @return array
     */
    public static function fetchAllConfigFieldRules()
    {
        $rows = DB::table('config')->field('name,type')->select();
        $rules = array();
        foreach ((array) $rows as $row) {
            $name = isset($row['name']) ? $row['name'] : '';
            if ($name === '') {
                continue;
            }
            $type = isset($row['type']) ? $row['type'] : '';
            $rules[$name] = ($type === 'array') ? 'array' : '';
        }

        return $rules;
    }

    /**
     * 供表单校验：config 表 name => tab（判断字段是否渲染在当前提交 Tab 的表单内）。
     *
     * @return array
     */
    public static function fetchConfigTabs()
    {
        $rows = DB::table('config')->field('name,tab')->select();
        $tabs = array();
        foreach ((array) $rows as $row) {
            $name = isset($row['name']) ? $row['name'] : '';
            if ($name === '') {
                continue;
            }
            $tabs[$name] = isset($row['tab']) ? (string) $row['tab'] : '';
        }

        return $tabs;
    }

    /**
     * 供表单校验：parameter 表行对应 POST 键 _parameter_{name}。
     *
     * @return array
     */
    public static function fetchParameterPrefixedRules()
    {
        $rows = DB::table('parameter')->field('name')->select();
        $rules = array();
        foreach ((array) $rows as $row) {
            $name = isset($row['name']) ? $row['name'] : '';
            if ($name === '') {
                continue;
            }
            $rules['_parameter_' . $name] = '';
        }

        return $rules;
    }

    /**
     * 更新单个 config 项。
     *
     * @param string $name
     * @param string $value
     * @return void
     */
    public static function updateConfigValue($name, $value)
    {
        DB::table('config')->where('name', $name)->update(array('value' => $value));
    }

    /**
     * 按 config.name 读取单行（无唯一索引场景下的查询封装）。
     *
     * @param string $name
     * @return \Dou\Core\Orm\Model|null
     */
    public static function findRowByConfigName($name)
    {
        return static::where('name', $name)->first();
    }

    /**
     * 将已通过校验的白名单数据写入 config / parameter。
     *
     * @param array $data
     * @return void
     */
    public static function persistFromValidated(array $data)
    {
        foreach ($data as $name => $value) {
            if (strpos($name, '_parameter_') === 0) {
                $pname = str_replace('_parameter_', '', $name);
                DB::table('parameter')->where('name', $pname)->update(array('value' => $value));
            }

            $stored = $value;
            if (is_array($stored)) {
                $stored = serialize($stored);
            }

            DB::table('config')->where('name', $name)->update(array('value' => $stored));
        }
    }
}
