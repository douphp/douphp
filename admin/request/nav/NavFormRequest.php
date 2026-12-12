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

namespace Dou\Admin\Request\Nav;

use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 主导航表单请求（按场景复用）。
 *
 * 场景与控制器动作一一对应：store、update。
 */
class NavFormRequest extends FormRequest
{
    /**
     * @return array
     */
    protected function validationData()
    {
        $data = parent::validationData();

        if ($this->scene === 'update' && !isset($data['id']) && request()) {
            $data['id'] = request()->integer('id', 0);
        }

        return $data;
    }

    /**
     * @return array
     */
    public function rules()
    {
        $rules = array(
            'name' => 'required|max:200',
            'type' => 'in:middle,top,bottom',
            'parent_id' => 'integer',
            'sort' => 'integer',
            'nav_menu' => '',
            'guide' => '',
            'icon' => '',
            // 图标删除标记：随主表单提交后由 Service 清空字段并回收旧图
            'icon_delete' => '',
        );

        if ($this->scene === 'update') {
            $rules['id'] = 'required|integer|min_value:1';
            $rules['status'] = 'integer|between_value:0,1';
        }

        return $rules;
    }
}
